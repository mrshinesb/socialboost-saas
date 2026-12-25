<?php

namespace App\Services\Payments;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Thin Stripe API client over the Http facade (no SDK dependency).
 * Hosted Checkout automatically offers cards (Visa/Mastercard/Amex),
 * Apple Pay and Google Pay when enabled in the Stripe dashboard.
 */
class StripeGateway
{
    public function configured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    private function post(string $path, array $data): array
    {
        $response = Http::asForm()->withToken(config('services.stripe.secret'))
            ->acceptJson()->post('https://api.stripe.com/v1/'.$path, $data);
        if ($response->failed() || ! $response->json('id')) {
            throw ValidationException::withMessages(['provider' => 'Stripe could not start checkout. Please try again.']);
        }

        return $response->json();
    }

    /**
     * Recurring subscription checkout. Promo discount is applied with a
     * one-time amount_off coupon, so only the first period is discounted
     * and renewals bill the full plan price.
     */
    public function subscriptionCheckout(array $args): string
    {
        $data = [
            'mode' => 'subscription',
            'customer_email' => $args['email'],
            'client_reference_id' => (string) $args['subscription_id'],
            'success_url' => $args['success_url'],
            'cancel_url' => $args['cancel_url'],
            'metadata' => ['type' => 'subscription', 'subscription_id' => $args['subscription_id'], 'workspace_id' => $args['workspace_id']],
            'subscription_data' => ['metadata' => ['subscription_id' => $args['subscription_id'], 'workspace_id' => $args['workspace_id']]],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($args['currency']),
                    'unit_amount' => $args['amount_minor'],
                    'recurring' => ['interval' => $args['interval']],
                    'product_data' => ['name' => $args['name']],
                ],
            ]],
        ];
        if (($args['discount_minor'] ?? 0) > 0) {
            $coupon = $this->post('coupons', [
                'amount_off' => $args['discount_minor'],
                'currency' => strtolower($args['currency']),
                'duration' => 'once',
                'name' => 'Promo discount',
            ]);
            $data['discounts'] = [['coupon' => $coupon['id']]];
        }

        return $this->post('checkout/sessions', $data)['url'];
    }

    /** One-time payment checkout (templates). */
    public function paymentCheckout(array $args): string
    {
        $session = $this->post('checkout/sessions', [
            'mode' => 'payment',
            'customer_email' => $args['email'],
            'client_reference_id' => (string) $args['template_order_id'],
            'success_url' => $args['success_url'],
            'cancel_url' => $args['cancel_url'],
            'metadata' => ['type' => 'template_order', 'template_order_id' => $args['template_order_id'], 'workspace_id' => $args['workspace_id']],
            'payment_intent_data' => ['metadata' => ['template_order_id' => $args['template_order_id']]],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($args['currency']),
                    'unit_amount' => $args['amount_minor'],
                    'product_data' => ['name' => $args['name']],
                ],
            ]],
        ]);

        return $session['url'];
    }

    public function cancelSubscription(string $providerSubscriptionId): void
    {
        Http::withToken(config('services.stripe.secret'))->acceptJson()
            ->delete('https://api.stripe.com/v1/subscriptions/'.$providerSubscriptionId);
    }

    /** Verify Stripe-Signature header against the raw payload. */
    public function verifyWebhook(string $payload, ?string $header): bool
    {
        $secret = config('services.stripe.webhook_secret');
        if (! $secret || ! $header) {
            return false;
        }
        $parts = [];
        foreach (explode(',', $header) as $pair) {
            [$k, $v] = array_pad(explode('=', trim($pair), 2), 2, '');
            $parts[$k][] = $v;
        }
        $timestamp = $parts['t'][0] ?? null;
        if (! $timestamp || abs(time() - (int) $timestamp) > 300) {
            return false;
        }
        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        foreach ($parts['v1'] ?? [] as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
