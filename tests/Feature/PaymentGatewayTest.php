<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use App\Models\TemplateOrder;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Workspace $workspace;

    private SubscriptionPlan $pro;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.stripe.secret' => 'sk_test_x',
            'services.stripe.webhook_secret' => 'whsec_test',
            'services.paypal.client_id' => 'client',
            'services.paypal.secret' => 'secret',
            'services.paypal.webhook_id' => 'WH-1',
            'services.paypal.mode' => 'sandbox',
            'services.paypal.product_id' => 'PROD-1',
            'services.paypal.plans.pro' => 'P-PRO',
        ]);
        $free = SubscriptionPlan::create(['name' => 'Free', 'slug' => 'free']);
        $this->pro = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro', 'price_minor' => 1900]);
        $this->customer = User::factory()->create(['status' => 'active', 'category' => 'cafe']);
        $this->workspace = Workspace::create(['owner_id' => $this->customer->id, 'name' => 'Cafe', 'slug' => 'cafe', 'status' => 'active']);
        $this->workspace->subscriptions()->create(['subscription_plan_id' => $free->id, 'status' => 'active', 'starts_at' => now()]);
        $this->actingAs($this->customer, 'sanctum');
    }

    private function fakeStripe(): void
    {
        Http::fake([
            '*api.stripe.com/v1/coupons' => Http::response(['id' => 'coupon_1']),
            '*api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_1', 'url' => 'https://checkout.stripe.com/cs_1']),
            '*api.stripe.com*' => Http::response(['id' => 'ok']),
        ]);
    }

    private function fakePayPal(): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/v1/billing/plans' => Http::response(['id' => 'P-NEW']),
            '*/v1/billing/subscriptions' => Http::response(['id' => 'I-1', 'links' => [['rel' => 'approve', 'href' => 'https://paypal.example/approve']]]),
            '*/v2/checkout/orders/*/capture' => Http::response([
                'id' => 'ORDER-1', 'status' => 'COMPLETED',
                'purchase_units' => [['custom_id' => (string) TemplateOrder::max('id'), 'payments' => ['captures' => [[
                    'id' => 'CAP-1', 'amount' => ['value' => '9.00', 'currency_code' => 'EUR'],
                ]]]]],
            ]),
            '*/v2/checkout/orders' => Http::response(['id' => 'ORDER-1', 'links' => [['rel' => 'approve', 'href' => 'https://paypal.example/order']]]),
            '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
            '*' => Http::response(['id' => 'ok']),
        ]);
    }

    private function stripeWebhook(array $event)
    {
        $payload = json_encode($event);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

        return $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t=$timestamp,v1=$signature",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    public function test_stripe_subscription_checkout_with_promo_creates_pending_and_coupon(): void
    {
        $this->fakeStripe();
        PromoCode::create(['code' => 'SAVE20', 'discount_type' => 'percentage', 'discount_value' => 20, 'plan_slugs' => ['pro']]);

        $this->postJson("/api/v1/subscription/checkout/{$this->pro->id}", ['provider' => 'stripe', 'promo_code' => 'SAVE20'])
            ->assertOk()->assertJson(['checkout_url' => 'https://checkout.stripe.com/cs_1']);

        $pending = $this->workspace->pendingSubscription;
        $this->assertSame('stripe', $pending->provider);
        $this->assertSame(380, $pending->discount_minor);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/coupons') && $r['amount_off'] == 380 && $r['duration'] === 'once');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/checkout/sessions')
            && $r['mode'] === 'subscription'
            && $r['line_items'][0]['price_data']['unit_amount'] == 1900
            && $r['discounts'][0]['coupon'] === 'coupon_1');
    }

    public function test_paypal_subscription_checkout_uses_configured_plan(): void
    {
        $this->fakePayPal();
        $this->postJson("/api/v1/subscription/checkout/{$this->pro->id}", ['provider' => 'paypal'])
            ->assertOk()->assertJson(['checkout_url' => 'https://paypal.example/approve']);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/billing/subscriptions') && $r['plan_id'] === 'P-PRO'
            && $r['custom_id'] === (string) $this->workspace->pendingSubscription->id);
    }

    public function test_stripe_webhook_activates_idempotently_and_records_payment(): void
    {
        $this->fakeStripe();
        $this->postJson("/api/v1/subscription/checkout/{$this->pro->id}", ['provider' => 'stripe'])->assertOk();
        $pending = $this->workspace->pendingSubscription;

        $event = ['type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'mode' => 'subscription', 'payment_status' => 'paid',
            'subscription' => 'sub_123', 'payment_intent' => 'pi_1', 'amount_total' => 1900, 'currency' => 'eur',
            'metadata' => ['type' => 'subscription', 'subscription_id' => $pending->id, 'workspace_id' => $this->workspace->id],
        ]]];
        $this->stripeWebhook($event)->assertOk();
        $this->stripeWebhook($event)->assertOk(); // duplicate delivery

        $this->assertSame('pro', $this->workspace->subscriptions()->current()->sole()->plan->slug);
        $this->assertSame('sub_123', $pending->refresh()->provider_subscription_id);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['provider' => 'stripe', 'provider_payment_id' => 'pi_1', 'amount_minor' => 1900, 'status' => 'paid']);

        // Renewal invoice adds a second payment and extends ends_at.
        $this->stripeWebhook(['type' => 'invoice.paid', 'data' => ['object' => [
            'id' => 'in_2', 'subscription' => 'sub_123', 'amount_paid' => 1900, 'currency' => 'eur',
            'billing_reason' => 'subscription_cycle',
            'lines' => ['data' => [['period' => ['end' => now()->addMonths(2)->timestamp]]]],
        ]]])->assertOk();
        $this->assertDatabaseCount('payments', 2);

        // Bad signature is rejected.
        $this->call('POST', '/webhooks/stripe', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 't=1,v1=bad', 'CONTENT_TYPE' => 'application/json'], '{}')
            ->assertStatus(400);
    }

    public function test_paypal_webhook_activates_and_records_sale(): void
    {
        $this->fakePayPal();
        $this->postJson("/api/v1/subscription/checkout/{$this->pro->id}", ['provider' => 'paypal'])->assertOk();
        $pending = $this->workspace->pendingSubscription;

        $this->postJson('/webhooks/paypal', [
            'event_type' => 'BILLING.SUBSCRIPTION.ACTIVATED',
            'resource' => ['id' => 'I-1', 'custom_id' => (string) $pending->id],
        ])->assertOk();
        $this->postJson('/webhooks/paypal', [
            'event_type' => 'PAYMENT.SALE.COMPLETED',
            'resource' => ['id' => 'SALE-1', 'billing_agreement_id' => 'I-1', 'amount' => ['total' => '19.00', 'currency' => 'EUR']],
        ])->assertOk();
        // Duplicate sale does not double-record.
        $this->postJson('/webhooks/paypal', [
            'event_type' => 'PAYMENT.SALE.COMPLETED',
            'resource' => ['id' => 'SALE-1', 'billing_agreement_id' => 'I-1', 'amount' => ['total' => '19.00', 'currency' => 'EUR']],
        ])->assertOk();

        $this->assertSame('active', $pending->refresh()->status);
        $this->assertSame('I-1', $pending->provider_subscription_id);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_template_purchase_stripe_unlocks_via_webhook(): void
    {
        $this->fakeStripe();
        $template = PageTemplate::create(['name' => 'Folio', 'category' => 'cafe', 'layout' => 'classic', 'palette' => 'iris', 'price_minor' => 900, 'available' => true]);

        $this->postJson("/api/v1/templates/{$template->id}/checkout", ['provider' => 'stripe'])
            ->assertOk()->assertJson(['checkout_url' => 'https://checkout.stripe.com/cs_1']);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/checkout/sessions') && $r['mode'] === 'payment'
            && $r['line_items'][0]['price_data']['unit_amount'] == 900);
        $order = TemplateOrder::sole();
        $this->assertSame('pending', $order->status);

        $event = ['type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'mode' => 'payment', 'payment_status' => 'paid', 'payment_intent' => 'pi_t1',
            'amount_total' => 900, 'currency' => 'eur',
            'metadata' => ['type' => 'template_order', 'template_order_id' => $order->id],
        ]]];
        $this->stripeWebhook($event)->assertOk();
        $this->stripeWebhook($event)->assertOk();

        $this->assertSame('approved', $order->refresh()->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['template_order_id' => $order->id, 'amount_minor' => 900]);

        // Already owned: checkout refused.
        $this->postJson("/api/v1/templates/{$template->id}/checkout", ['provider' => 'stripe'])
            ->assertUnprocessable();
    }

    public function test_template_purchase_paypal_captures_on_return(): void
    {
        $this->fakePayPal();
        $template = PageTemplate::create(['name' => 'Folio', 'category' => 'cafe', 'layout' => 'classic', 'palette' => 'iris', 'price_minor' => 900, 'available' => true]);

        $this->postJson("/api/v1/templates/{$template->id}/checkout", ['provider' => 'paypal'])
            ->assertOk()->assertJson(['checkout_url' => 'https://paypal.example/order']);
        $order = TemplateOrder::sole();
        $this->assertSame('ORDER-1', $order->provider_order_id);

        $this->actingAs($this->customer)->get('/dashboard/templates/payment/paypal/return?token=ORDER-1')
            ->assertRedirect('/dashboard/templates');
        $this->assertSame('approved', $order->refresh()->status);
        $this->assertDatabaseHas('payments', ['provider' => 'paypal', 'provider_payment_id' => 'CAP-1', 'template_order_id' => $order->id]);
    }

    public function test_unconfigured_gateway_is_refused(): void
    {
        config(['services.stripe.secret' => null]);
        $this->postJson("/api/v1/subscription/checkout/{$this->pro->id}", ['provider' => 'stripe'])
            ->assertUnprocessable()->assertJsonValidationErrors('provider');
        $this->assertNull($this->workspace->pendingSubscription);
    }
}
