<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Thin PayPal REST client over the Http facade (no SDK dependency).
 * PayPal checkout offers PayPal balance and card payments.
 */
class PayPalGateway
{
    public function configured(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.secret'));
    }

    private function base(): string
    {
        return config('services.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function token(): string
    {
        $response = Http::asForm()
            ->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.secret'))
            ->post($this->base().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        if ($response->failed() || ! $response->json('access_token')) {
            throw ValidationException::withMessages(['provider' => 'PayPal could not start checkout. Please try again.']);
        }

        return $response->json('access_token');
    }

    private function post(string $path, array $data, bool $allowEmpty = false): array
    {
        $response = Http::withToken($this->token())->acceptJson()->post($this->base().$path, $data);
        if ($response->failed() || (! $allowEmpty && ! $response->json('id'))) {
            Log::warning('PayPal API error', ['path' => $path, 'status' => $response->status()]);
            throw ValidationException::withMessages(['provider' => 'PayPal could not start checkout. Please try again.']);
        }

        return $response->json() ?? [];
    }

    private function approveUrl(array $resource): string
    {
        foreach ($resource['links'] ?? [] as $link) {
            if (in_array($link['rel'] ?? '', ['approve', 'payer-action'], true)) {
                return $link['href'];
            }
        }
        throw ValidationException::withMessages(['provider' => 'PayPal could not start checkout. Please try again.']);
    }

    private function money(int $minor, string $currency): array
    {
        return ['currency_code' => strtoupper($currency), 'value' => number_format($minor / 100, 2, '.', '')];
    }

    /**
     * Resolve a billing plan id. Configured ids (PAYPAL_PLAN_PRO /
     * PAYPAL_PLAN_BUSINESS) are reused when there is no promo. With a
     * promo, or when no plan is configured, a product + plan are created
     * via the API; a promo becomes a one-cycle TRIAL billing cycle at the
     * discounted price, then REGULAR cycles at full price. Created ids
     * are logged so they can be pinned in .env.
     */
    private function planId(array $args): string
    {
        $configured = config('services.paypal.plans.'.$args['plan_slug']);
        if ($configured && ! ($args['discount_minor'] ?? 0)) {
            return $configured;
        }

        $productId = config('services.paypal.product_id');
        if (! $productId) {
            $product = $this->post('/v1/catalogs/products', [
                'name' => config('app.name').' subscription',
                'type' => 'SERVICE',
                'category' => 'SOFTWARE',
            ]);
            $productId = $product['id'];
            Log::info('PayPal product created; set PAYPAL_PRODUCT_ID to reuse it.', ['id' => $productId]);
        }

        $interval = $args['interval'] === 'year' ? 'YEAR' : 'MONTH';
        $cycles = [];
        $sequence = 1;
        if (($args['discount_minor'] ?? 0) > 0) {
            $cycles[] = [
                'frequency' => ['interval_unit' => $interval, 'interval_count' => 1],
                'tenure_type' => 'TRIAL',
                'sequence' => $sequence++,
                'total_cycles' => 1,
                'pricing_scheme' => ['fixed_price' => $this->money($args['amount_minor'] - $args['discount_minor'], $args['currency'])],
            ];
        }
        $cycles[] = [
            'frequency' => ['interval_unit' => $interval, 'interval_count' => 1],
            'tenure_type' => 'REGULAR',
            'sequence' => $sequence,
            'total_cycles' => 0,
            'pricing_scheme' => ['fixed_price' => $this->money($args['amount_minor'], $args['currency'])],
        ];

        $plan = $this->post('/v1/billing/plans', [
            'product_id' => $productId,
            'name' => $args['name'],
            'billing_cycles' => $cycles,
            'payment_preferences' => [
                'auto_bill_outstanding' => true,
                'setup_fee_failure_action' => 'CONTINUE',
                'payment_failure_threshold' => 3,
            ],
        ]);
        Log::info('PayPal billing plan created; set PAYPAL_PLAN_'.strtoupper($args['plan_slug']).' to reuse it (no-promo checkouts).', ['id' => $plan['id']]);

        return $plan['id'];
    }

    public function subscriptionCheckout(array $args): string
    {
        $subscription = $this->post('/v1/billing/subscriptions', [
            'plan_id' => $this->planId($args),
            'custom_id' => (string) $args['subscription_id'],
            'subscriber' => ['email_address' => $args['email']],
            'application_context' => [
                'brand_name' => config('app.name'),
                'user_action' => 'SUBSCRIBE_NOW',
                'return_url' => $args['success_url'],
                'cancel_url' => $args['cancel_url'],
            ],
        ]);

        return $this->approveUrl($subscription);
    }

    /** One-time order (templates). Returns [approve_url, order_id]. */
    public function orderCheckout(array $args): array
    {
        $order = $this->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => (string) $args['template_order_id'],
                'description' => $args['name'],
                'amount' => $this->money($args['amount_minor'], $args['currency']),
            ]],
            'application_context' => [
                'brand_name' => config('app.name'),
                'user_action' => 'PAY_NOW',
                'return_url' => $args['success_url'],
                'cancel_url' => $args['cancel_url'],
            ],
        ]);

        return [$this->approveUrl($order), $order['id']];
    }

    public function captureOrder(string $orderId): array
    {
        return $this->post('/v2/checkout/orders/'.$orderId.'/capture', [], allowEmpty: true);
    }

    public function cancelSubscription(string $providerSubscriptionId): void
    {
        try {
            $this->post('/v1/billing/subscriptions/'.$providerSubscriptionId.'/cancel', ['reason' => 'Replaced by a new subscription'], allowEmpty: true);
        } catch (\Throwable) {
            // Best effort: local cancellation still proceeds.
        }
    }

    /** Verify a webhook via PayPal's verify-webhook-signature API. */
    public function verifyWebhook(array $headers, array $event): bool
    {
        $webhookId = config('services.paypal.webhook_id');
        if (! $webhookId || ! $this->configured()) {
            return false;
        }
        try {
            $response = Http::withToken($this->token())->acceptJson()
                ->post($this->base().'/v1/notifications/verify-webhook-signature', [
                    'auth_algo' => $headers['paypal-auth-algo'] ?? '',
                    'cert_url' => $headers['paypal-cert-url'] ?? '',
                    'transmission_id' => $headers['paypal-transmission-id'] ?? '',
                    'transmission_sig' => $headers['paypal-transmission-sig'] ?? '',
                    'transmission_time' => $headers['paypal-transmission-time'] ?? '',
                    'webhook_id' => $webhookId,
                    'webhook_event' => $event,
                ]);
        } catch (\Throwable) {
            return false;
        }

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }
}
