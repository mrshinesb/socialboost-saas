<?php

namespace App\Services\Payments;

use App\Models\PageTemplate;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\TemplateOrder;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Creates hosted checkouts and applies verified webhook outcomes.
 * All state changes are idempotent: payments dedupe on
 * provider + provider_payment_id, and activating an already-active
 * subscription / approving an already-approved order is a no-op.
 */
class PaymentProcessor
{
    public function __construct(
        private StripeGateway $stripe,
        private PayPalGateway $paypal,
    ) {}

    public function gateways(): array
    {
        return ['stripe' => $this->stripe->configured(), 'paypal' => $this->paypal->configured()];
    }

    private function assertConfigured(string $provider): void
    {
        if (! $this->gateways()[$provider]) {
            throw ValidationException::withMessages(['provider' => ucfirst($provider).' payments are not configured yet.']);
        }
    }

    /** Start a subscription checkout; returns the hosted checkout URL. */
    public function subscriptionCheckout(User $user, SubscriptionPlan $plan, string $provider, ?string $promoCode): string
    {
        $this->assertConfigured($provider);
        if ($plan->price_minor <= 0) {
            throw ValidationException::withMessages(['plan' => 'The free plan does not need payment.']);
        }

        $subscription = DB::transaction(function () use ($user, $plan, $provider, $promoCode) {
            $workspace = Workspace::lockForUpdate()->findOrFail($user->billingWorkspace()->id);
            $plan = SubscriptionPlan::available()->lockForUpdate()->findOrFail($plan->id);
            if ($workspace->pendingSubscription || $workspace->currentSubscription?->subscription_plan_id == $plan->id) {
                throw ValidationException::withMessages(['plan' => 'Check your current and pending plans before paying for a change.']);
            }
            $subscription = $workspace->subscriptions()->make([
                'subscription_plan_id' => $plan->id, 'status' => 'pending', 'provider' => $provider,
            ]);
            if ($promoCode) {
                $subscription->quotePromo($promoCode, $plan, $workspace->owner_id);
            }
            $subscription->save();

            return $subscription->setRelation('plan', $plan)->setRelation('workspace', $workspace);
        });

        $args = [
            'email' => $user->email,
            'subscription_id' => $subscription->id,
            'workspace_id' => $subscription->workspace_id,
            'plan_slug' => $plan->slug,
            'name' => config('app.name').' '.$plan->name,
            'amount_minor' => $plan->price_minor,
            'discount_minor' => (int) $subscription->discount_minor,
            'currency' => $plan->currency,
            'interval' => $plan->billing_interval,
            'success_url' => route('plans').'?payment=success',
            'cancel_url' => route('plans').'?payment=cancelled',
        ];

        try {
            return $provider === 'stripe'
                ? $this->stripe->subscriptionCheckout($args)
                : $this->paypal->subscriptionCheckout($args);
        } catch (\Throwable $e) {
            // Free the pending slot so the customer can retry.
            $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            throw $e;
        }
    }

    /** Start a one-time template checkout; returns the hosted checkout URL. */
    public function templateCheckout(User $user, PageTemplate $template, string $provider): string
    {
        $this->assertConfigured($provider);
        if ($template->price_minor <= 0) {
            throw ValidationException::withMessages(['template' => 'This template is free.']);
        }

        $order = DB::transaction(function () use ($user, $template, $provider) {
            $template = PageTemplate::forCustomer($user)->lockForUpdate()->findOrFail($template->id);
            $order = $template->orders()->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'approved'])->lockForUpdate()->first();
            if ($order?->status === 'approved') {
                throw ValidationException::withMessages(['template' => 'You already own this template.']);
            }
            // Reuse a pending manual request so paying approves that order.
            $order ??= $template->orders()->make(['user_id' => $user->id, 'status' => 'pending']);
            $order->fill(['price_minor' => $template->price_minor, 'provider' => $provider])->save();

            return $order->setRelation('template', $template);
        });

        $args = [
            'email' => $user->email,
            'template_order_id' => $order->id,
            'workspace_id' => $user->billingWorkspace()?->id,
            'name' => config('app.name').' template: '.$template->name,
            'amount_minor' => $template->price_minor,
            'currency' => 'EUR',
            'success_url' => $provider === 'paypal'
                ? route('templates.payment.paypal.return')
                : route('templates.index').'?payment=success',
            'cancel_url' => route('templates.index').'?payment=cancelled',
        ];

        if ($provider === 'stripe') {
            return $this->stripe->paymentCheckout($args);
        }
        [$url, $orderId] = $this->paypal->orderCheckout($args);
        $order->update(['provider_order_id' => $orderId]);

        return $url;
    }

    /**
     * Activate a paid subscription: cancel the workspace's other current
     * subscriptions (and their provider billing, best effort), redeem the
     * promo once, and record the payment.
     */
    public function activateSubscription(Subscription $subscription, ?string $providerSubscriptionId, ?array $payment = null, ?Carbon $periodEnd = null): void
    {
        $replaced = [];
        DB::transaction(function () use ($subscription, $providerSubscriptionId, $payment, $periodEnd, &$replaced) {
            $workspace = Workspace::lockForUpdate()->findOrFail($subscription->workspace_id);
            $subscription = Subscription::lockForUpdate()->findOrFail($subscription->id);
            if ($providerSubscriptionId && ! $subscription->provider_subscription_id) {
                $subscription->provider_subscription_id = $providerSubscriptionId;
            }
            if ($subscription->status !== 'active') {
                $replaced = $workspace->subscriptions()->current()->whereKeyNot($subscription->id)
                    ->whereNotNull('provider_subscription_id')->get()
                    ->map(fn ($old) => [$old->provider, $old->provider_subscription_id])->all();
                $workspace->subscriptions()->current()->whereKeyNot($subscription->id)
                    ->update(['status' => 'cancelled', 'ends_at' => now(), 'cancelled_at' => now()]);
                $plan = $subscription->plan;
                $subscription->fill([
                    'status' => 'active',
                    'starts_at' => $subscription->starts_at ?? now(),
                    'ends_at' => $periodEnd ?? now()->add($plan->billing_interval === 'year' ? '1 year' : '1 month'),
                ])->save();
                if ($subscription->promo_code_id && ! $subscription->promoCode->redemptions()
                    ->where('subscription_id', $subscription->id)->exists()) {
                    $subscription->redeemPromo($plan, $workspace);
                }
            } elseif ($periodEnd) {
                $subscription->update(['ends_at' => $periodEnd]);
            }
            if ($payment) {
                $this->recordPayment($workspace->id, $subscription->id, null, $payment);
            }
        });

        foreach ($replaced as [$provider, $id]) {
            try {
                $provider === 'stripe' ? $this->stripe->cancelSubscription($id) : $this->paypal->cancelSubscription($id);
            } catch (\Throwable $e) {
                Log::warning('Could not cancel replaced provider subscription', ['provider' => $provider, 'id' => $id]);
            }
        }
    }

    /** Renewal payment for an already-known provider subscription. */
    public function renewalPayment(string $provider, string $providerSubscriptionId, array $payment, ?Carbon $periodEnd = null): void
    {
        $subscription = Subscription::where('provider', $provider)
            ->where('provider_subscription_id', $providerSubscriptionId)->first();
        if (! $subscription) {
            Log::warning('Renewal for unknown subscription', compact('provider', 'providerSubscriptionId'));

            return;
        }
        if ($subscription->status === 'pending') {
            $this->activateSubscription($subscription, $providerSubscriptionId, $payment, $periodEnd);

            return;
        }
        DB::transaction(function () use ($subscription, $payment, $periodEnd) {
            $subscription = Subscription::lockForUpdate()->findOrFail($subscription->id);
            $plan = $subscription->plan;
            $base = $subscription->ends_at?->isFuture() ? $subscription->ends_at : now();
            // The first payment must not extend the period activation set.
            $isFirstPayment = ! $subscription->payments()->exists();
            $subscription->update([
                'status' => 'active',
                'ends_at' => $periodEnd ?? ($isFirstPayment && $subscription->ends_at
                    ? $subscription->ends_at
                    : $base->copy()->add($plan->billing_interval === 'year' ? '1 year' : '1 month')),
            ]);
            $this->recordPayment($subscription->workspace_id, $subscription->id, null, $payment);
        });
    }

    public function cancelSubscription(string $provider, string $providerSubscriptionId, ?Carbon $periodEnd = null): void
    {
        Subscription::where('provider', $provider)
            ->where('provider_subscription_id', $providerSubscriptionId)
            ->whereIn('status', ['active', 'trialing', 'pending'])
            ->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'ends_at' => $periodEnd ?? now(),
            ]);
    }

    /** Mark a template order approved (unlocked) and record the payment. */
    public function approveTemplateOrder(TemplateOrder $order, ?array $payment = null, ?string $providerOrderId = null): void
    {
        DB::transaction(function () use ($order, $payment, $providerOrderId) {
            $order = TemplateOrder::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== 'approved') {
                $order->update([
                    'status' => 'approved',
                    'provider_order_id' => $providerOrderId ?? $order->provider_order_id,
                ]);
            }
            if ($payment) {
                $workspaceId = $order->user->billingWorkspace()?->id;
                if ($workspaceId) {
                    $this->recordPayment($workspaceId, null, $order->id, $payment);
                }
            }
        });
    }

    private function recordPayment(int $workspaceId, ?int $subscriptionId, ?int $templateOrderId, array $payment): void
    {
        Payment::firstOrCreate(
            ['provider' => $payment['provider'], 'provider_payment_id' => $payment['provider_payment_id']],
            [
                'workspace_id' => $workspaceId,
                'subscription_id' => $subscriptionId,
                'template_order_id' => $templateOrderId,
                'amount_minor' => $payment['amount_minor'],
                'currency' => $payment['currency'] ?? 'EUR',
                'status' => 'paid',
                'description' => $payment['description'] ?? null,
                'paid_at' => now(),
                'provider_metadata' => $payment['metadata'] ?? null,
            ]
        );
    }

    public function capturePayPalOrder(string $orderId): ?TemplateOrder
    {
        $result = $this->paypal->captureOrder($orderId);
        $capture = $result['purchase_units'][0]['payments']['captures'][0] ?? null;
        $customId = $result['purchase_units'][0]['custom_id'] ?? ($capture['custom_id'] ?? null);
        $order = $customId ? TemplateOrder::find($customId)
            : TemplateOrder::where('provider_order_id', $orderId)->first();
        if ($order && ($result['status'] ?? '') === 'COMPLETED' && $capture) {
            $this->approveTemplateOrder($order, [
                'provider' => 'paypal',
                'provider_payment_id' => $capture['id'],
                'amount_minor' => (int) round(((float) ($capture['amount']['value'] ?? 0)) * 100),
                'currency' => $capture['amount']['currency_code'] ?? 'EUR',
                'description' => 'Template purchase',
                'metadata' => ['order_id' => $orderId],
            ], $orderId);
        }

        return $order;
    }
}
