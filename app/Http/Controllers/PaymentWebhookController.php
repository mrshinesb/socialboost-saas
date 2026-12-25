<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\TemplateOrder;
use App\Services\Payments\PaymentProcessor;
use App\Services\Payments\PayPalGateway;
use App\Services\Payments\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private PaymentProcessor $payments,
        private StripeGateway $stripe,
        private PayPalGateway $paypal,
    ) {}

    public function stripe(Request $request)
    {
        if (! $this->stripe->verifyWebhook($request->getContent(), $request->header('Stripe-Signature'))) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }
        $event = $request->json()->all();
        $object = $event['data']['object'] ?? [];

        switch ($event['type'] ?? '') {
            case 'checkout.session.completed':
                if (($object['payment_status'] ?? '') !== 'paid' && ($object['mode'] ?? '') === 'payment') {
                    break;
                }
                $metadata = $object['metadata'] ?? [];
                if (($metadata['type'] ?? '') === 'template_order' && isset($metadata['template_order_id'])) {
                    $order = TemplateOrder::find($metadata['template_order_id']);
                    if ($order) {
                        $this->payments->approveTemplateOrder($order, [
                            'provider' => 'stripe',
                            'provider_payment_id' => $object['payment_intent'] ?? $object['id'],
                            'amount_minor' => $object['amount_total'] ?? $order->price_minor,
                            'currency' => strtoupper($object['currency'] ?? 'eur'),
                            'description' => 'Template purchase',
                            'metadata' => ['checkout_session_id' => $object['id']],
                        ], $object['id']);
                    }
                } elseif (isset($metadata['subscription_id'])) {
                    $subscription = Subscription::find($metadata['subscription_id']);
                    if ($subscription) {
                        $this->payments->activateSubscription($subscription, $object['subscription'] ?? null, [
                            'provider' => 'stripe',
                            'provider_payment_id' => $object['payment_intent'] ?? $object['id'],
                            'amount_minor' => $object['amount_total'] ?? 0,
                            'currency' => strtoupper($object['currency'] ?? 'eur'),
                            'description' => 'Subscription payment',
                            'metadata' => ['checkout_session_id' => $object['id']],
                        ]);
                    }
                }
                break;

            case 'invoice.paid':
                $providerId = $object['subscription'] ?? ($object['parent']['subscription_details']['subscription'] ?? null);
                if (! $providerId) {
                    break;
                }
                $periodEnd = isset($object['lines']['data'][0]['period']['end'])
                    ? Carbon::createFromTimestamp($object['lines']['data'][0]['period']['end']) : null;
                // The first invoice duplicates checkout.session.completed;
                // only record payment here for renewals.
                $subscription = Subscription::where('provider', 'stripe')
                    ->where('provider_subscription_id', $providerId)->first();
                $metadataId = $object['parent']['subscription_details']['metadata']['subscription_id']
                    ?? $object['subscription_details']['metadata']['subscription_id'] ?? null;
                if (! $subscription && $metadataId) {
                    // Checkout webhook may not have arrived yet.
                    $subscription = Subscription::find($metadataId);
                    if ($subscription && $subscription->status === 'pending') {
                        $this->payments->activateSubscription($subscription, $providerId, [
                            'provider' => 'stripe',
                            'provider_payment_id' => $object['id'],
                            'amount_minor' => $object['amount_paid'] ?? 0,
                            'currency' => strtoupper($object['currency'] ?? 'eur'),
                            'description' => 'Subscription payment',
                        ], $periodEnd);
                        break;
                    }
                }
                $firstInvoice = ($object['billing_reason'] ?? '') === 'subscription_create' && $subscription?->status === 'active';
                $payment = $firstInvoice ? null : [
                    'provider' => 'stripe',
                    'provider_payment_id' => $object['id'],
                    'amount_minor' => $object['amount_paid'] ?? 0,
                    'currency' => strtoupper($object['currency'] ?? 'eur'),
                    'description' => 'Subscription renewal',
                ];
                if ($payment) {
                    $this->payments->renewalPayment('stripe', $providerId, $payment, $periodEnd);
                } elseif ($subscription && $periodEnd) {
                    $subscription->update(['ends_at' => $periodEnd]);
                }
                break;

            case 'customer.subscription.deleted':
                $this->payments->cancelSubscription('stripe', $object['id'],
                    isset($object['current_period_end']) ? Carbon::createFromTimestamp($object['current_period_end']) : null);
                break;

            case 'customer.subscription.updated':
                if (in_array($object['status'] ?? '', ['canceled', 'unpaid', 'incomplete_expired'], true)) {
                    $this->payments->cancelSubscription('stripe', $object['id'],
                        isset($object['current_period_end']) ? Carbon::createFromTimestamp($object['current_period_end']) : null);
                } elseif (($object['status'] ?? '') === 'active' && isset($object['current_period_end'])) {
                    Subscription::where('provider', 'stripe')->where('provider_subscription_id', $object['id'])
                        ->update(['ends_at' => Carbon::createFromTimestamp($object['current_period_end'])]);
                }
                break;
        }

        return response()->json(['received' => true]);
    }

    public function paypal(Request $request)
    {
        $event = $request->json()->all();
        $headers = collect($request->headers->all())->map(fn ($v) => $v[0] ?? '')->all();
        if (! $this->paypal->verifyWebhook($headers, $event)) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }
        $resource = $event['resource'] ?? [];

        switch ($event['event_type'] ?? '') {
            case 'BILLING.SUBSCRIPTION.ACTIVATED':
                $subscription = isset($resource['custom_id']) ? Subscription::find($resource['custom_id']) : null;
                $subscription ??= Subscription::where('provider', 'paypal')
                    ->where('provider_subscription_id', $resource['id'] ?? '')->first();
                if ($subscription) {
                    $next = $resource['billing_info']['next_billing_time'] ?? null;
                    $this->payments->activateSubscription($subscription, $resource['id'],
                        null, $next ? Carbon::parse($next) : null);
                }
                break;

            case 'PAYMENT.SALE.COMPLETED':
                if (! empty($resource['billing_agreement_id'])) {
                    $this->payments->renewalPayment('paypal', $resource['billing_agreement_id'], [
                        'provider' => 'paypal',
                        'provider_payment_id' => $resource['id'],
                        'amount_minor' => (int) round(((float) ($resource['amount']['total'] ?? 0)) * 100),
                        'currency' => $resource['amount']['currency'] ?? 'EUR',
                        'description' => 'Subscription payment',
                    ]);
                }
                break;

            case 'BILLING.SUBSCRIPTION.CANCELLED':
            case 'BILLING.SUBSCRIPTION.EXPIRED':
            case 'BILLING.SUBSCRIPTION.SUSPENDED':
                $next = $resource['billing_info']['next_billing_time'] ?? null;
                $this->payments->cancelSubscription('paypal', $resource['id'],
                    $next ? Carbon::parse($next) : null);
                break;

            case 'CHECKOUT.ORDER.APPROVED':
                try {
                    $this->payments->capturePayPalOrder($resource['id']);
                } catch (\Throwable) {
                    // Buyer return flow may have captured already.
                }
                break;

            case 'PAYMENT.CAPTURE.COMPLETED':
                $order = isset($resource['custom_id']) ? TemplateOrder::find($resource['custom_id']) : null;
                $orderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
                $order ??= $orderId ? TemplateOrder::where('provider_order_id', $orderId)->first() : null;
                if ($order) {
                    $this->payments->approveTemplateOrder($order, [
                        'provider' => 'paypal',
                        'provider_payment_id' => $resource['id'],
                        'amount_minor' => (int) round(((float) ($resource['amount']['value'] ?? 0)) * 100),
                        'currency' => $resource['amount']['currency_code'] ?? 'EUR',
                        'description' => 'Template purchase',
                        'metadata' => ['order_id' => $orderId],
                    ], $orderId);
                }
                break;
        }

        return response()->json(['received' => true]);
    }
}
