<?php

namespace Tests\Feature;

use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private SubscriptionPlan $pro;

    protected function setUp(): void
    {
        parent::setUp();
        $free = SubscriptionPlan::create(['name' => 'Free', 'slug' => 'free']);
        $this->registerVerified(['plan_id' => $free->id, 'category' => 'cafe', 'name' => 'Corner', 'email' => 'corner@example.org', 'password' => 'sample-password', 'password_confirmation' => 'sample-password']);
        $this->customer = User::sole();
        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->assignRole(Role::create(['name' => 'Admin']));
        foreach (['users.view', 'subscriptions.view', 'subscriptions.manage'] as $name) {
            $this->admin->givePermissionTo(Permission::create(['name' => $name]));
        }
        $this->pro = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro', 'price_minor' => 1900]);
    }

    public function test_request_and_approval_keep_one_active_subscription(): void
    {
        $workspace = $this->customer->billingWorkspace();
        $this->get('/dashboard/plans')->assertOk()->assertSee('Free')->assertSee('€19.00')->assertSee('50 menu items');
        $this->post("/dashboard/plans/{$this->pro->id}")->assertRedirect('/dashboard/plans');
        $pending = $workspace->pendingSubscription;
        $this->assertSame('free', $workspace->currentSubscription->plan->slug);
        $this->post("/dashboard/plans/{$this->pro->id}")->assertSessionHasErrors('plan');
        $this->get('/dashboard/plans')->assertSee('Withdraw request');
        $this->patch("/admin/plans/requests/$pending->id", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/plans')->assertOk()->assertSee('Approve');
        $this->get("/admin/customers/{$this->customer->id}")->assertOk()->assertSee('Review request');
        $this->patch("/admin/plans/requests/$pending->id", ['decision' => 'approve'])->assertRedirect('/admin/plans');
        $this->patch("/admin/plans/requests/$pending->id", ['decision' => 'approve'])->assertNotFound();
        $this->assertSame('pro', $workspace->subscriptions()->current()->sole()->plan->slug);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_create_edit_assign_and_apply_item_limits(): void
    {
        $this->actingAs($this->admin)->get('/admin/plans/create')->assertOk();
        $data = ['name' => 'Starter', 'price' => '9.95', 'billing_interval' => 'year', 'items' => 1, 'is_active' => 1];
        $this->post('/admin/plans', $data)->assertRedirect('/admin/plans');
        $plan = SubscriptionPlan::where('name', 'Starter')->sole();
        $this->assertEquals(995, $plan->price_minor);
        $this->get("/admin/plans/$plan->id/edit")->assertOk();
        $this->put("/admin/plans/customers/{$this->customer->id}/assign", ['plan_id' => $plan->id])->assertRedirect();
        $this->put("/admin/plans/$plan->id", ['is_active' => 0] + $data)->assertRedirect('/admin/plans');
        $free = SubscriptionPlan::where('slug', 'free')->sole();
        $this->put("/admin/plans/$free->id", $data)->assertSessionHasErrors('price');
        $this->actingAs($this->customer)->get('/dashboard/plans')->assertSee('Starter');
        $item = ['title' => 'Latte', 'price' => 2];
        $this->post('/dashboard/items', $item)->assertRedirect('/dashboard');
        $this->post('/dashboard/items', $item)->assertSessionHasErrors('title');
        $this->assertDatabaseCount('page_items', 1);
        $this->post("/dashboard/plans/$plan->id")->assertNotFound();
    }

    public function test_requests_can_be_withdrawn_or_declined(): void
    {
        $workspace = $this->customer->billingWorkspace();
        $this->post("/dashboard/plans/{$this->pro->id}");
        $id = $workspace->pendingSubscription()->firstOrFail()->id;
        $this->delete("/dashboard/plans/request/$id")->assertRedirect('/dashboard/plans');
        $this->post("/dashboard/plans/{$this->pro->id}");
        $id = $workspace->pendingSubscription()->firstOrFail()->id;
        $this->actingAs($this->admin)->patch("/admin/plans/requests/$id", ['decision' => 'decline'])->assertRedirect('/admin/plans');
        $this->assertNull($workspace->pendingSubscription);
        $this->assertSame('free', $workspace->currentSubscription->plan->slug);
    }

    public function test_promo_preview_and_approval_preserve_the_discount(): void
    {
        $this->get('/admin/promos')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/promos/create')->assertOk();
        $data = ['code' => 'save20', 'discount_type' => 'percentage', 'value' => 20, 'per_user_limit' => 1, 'plan_slugs' => ['pro'], 'is_active' => 1,
            'starts_at' => now()->subDay()->format('Y-m-d\TH:i'), 'expires_at' => now()->addDay()->format('Y-m-d\TH:i')];
        $this->post('/admin/promos', $data)->assertRedirect('/admin/promos');
        $promo = PromoCode::sole();
        $this->get('/admin/promos')->assertOk()->assertSee('SAVE20')->assertSee('20%');
        $this->get("/admin/promos/$promo->id/edit")->assertOk();
        $this->actingAs($this->customer)->post('/dashboard/plans/promo', ['promo_code' => 'save20'])->assertRedirect('/dashboard/plans');
        $this->get('/dashboard/plans')->assertSee('€15.20 first month')->assertSee('Save €3.80');
        $path = "/dashboard/plans/{$this->pro->id}";
        $this->post($path, ['promo_code' => 'SAVE20', 'quoted_minor' => 1])->assertSessionHasErrors('promo_code');
        $this->post($path, ['promo_code' => 'save20', 'quoted_minor' => 1520])->assertRedirect('/dashboard/plans');
        $change = $this->customer->billingWorkspace()->pendingSubscription;
        $this->assertSame(380, $change->discount_minor);
        $this->assertDatabaseCount('promo_redemptions', 0);
        $this->actingAs($this->admin)->get('/admin/plans')->assertSee('SAVE20')->assertSee('€15.20');
        $this->patch("/admin/plans/requests/$change->id", ['decision' => 'approve'])->assertRedirect('/admin/plans');
        $this->assertDatabaseHas('promo_redemptions', ['user_id' => $this->customer->id, 'subscription_id' => $change->id, 'discount_amount_minor' => 380]);
        $this->assertSame(1, $promo->refresh()->redeemed_count);
        $this->assertFalse($promo->availableFor($this->customer->id));
        $this->actingAs($this->customer)->get('/dashboard/plans')->assertSee('€15.20');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_expired_or_exhausted_quote_cannot_replace_the_active_plan(): void
    {
        $promo = PromoCode::create(['code' => 'FIXED', 'discount_type' => 'fixed', 'discount_value' => 5000, 'max_redemptions' => 1]);
        $path = "/dashboard/plans/{$this->pro->id}";
        $this->post($path, ['promo_code' => 'FIXED'])->assertRedirect('/dashboard/plans');
        $workspace = $this->customer->billingWorkspace();
        $change = $workspace->pendingSubscription;
        $this->assertSame(1900, $change->discount_minor);
        $review = "/admin/plans/requests/$change->id";
        $promo->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($this->admin)->patch($review, ['decision' => 'approve'])->assertSessionHasErrors('promo_code');
        $promo->update(['expires_at' => null, 'redeemed_count' => 1]);
        $this->patch($review, ['decision' => 'approve'])->assertSessionHasErrors('promo_code');
        $this->assertSame('free', $workspace->currentSubscription->plan->slug);
        $this->assertSame('pending', $change->refresh()->status);
        $this->patch($review, ['decision' => 'decline'])->assertRedirect('/admin/plans');
        $this->assertDatabaseCount('promo_redemptions', 0);
    }

    public function test_admin_assignment_validates_plan_scope_and_fixed_euro_amount(): void
    {
        $this->actingAs($this->admin);
        $data = ['code' => 'EURO', 'discount_type' => 'fixed', 'value' => '2.35', 'per_user_limit' => 1, 'plan_slugs' => ['free'], 'is_active' => 1];
        $this->post('/admin/promos', $data)->assertRedirect('/admin/promos');
        $promo = PromoCode::sole();
        $assign = "/admin/plans/customers/{$this->customer->id}/assign";
        $request = ['plan_id' => $this->pro->id, 'promo_code' => 'EURO'];
        $this->put($assign, $request)->assertSessionHasErrors('promo_code');
        $this->put("/admin/promos/$promo->id", ['plan_slugs' => ['pro']] + $data)->assertRedirect('/admin/promos');
        $this->put($assign, $request)->assertRedirect("/admin/customers/{$this->customer->id}");
        $this->assertDatabaseHas('promo_redemptions', ['discount_amount_minor' => 235]);
    }

    public function test_bulk_codes_have_fixed_limits_and_a_batch_scoped_csv(): void
    {
        $path = '/admin/promos/bulk';
        $this->get($path)->assertForbidden();
        $this->actingAs($this->admin)->get($path)->assertOk()->assertSee('Generate single-use codes');
        $data = ['quantity' => 1000, 'prefix' => 'test', 'discount_type' => 'percentage', 'value' => 20, 'plan_slugs' => ['pro'], 'is_active' => 1];
        $this->post($path, ['quantity' => 1001] + $data)->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('promo_codes', 0);
        $this->post($path, $data)->assertRedirect();
        $code = PromoCode::first();
        $this->assertSame(1000, PromoCode::distinct()->count('code'));
        $this->assertSame(['pro'], $code->plan_slugs);
        $this->assertStringStartsWith('TEST-', $code->code);
        $this->get("/admin/promos?batch=$code->batch_id")->assertOk()->assertSee('Download batch CSV');
        $this->put("/admin/promos/$code->id", ['max_redemptions' => 50, 'per_user_limit' => 5] + $data)->assertRedirect('/admin/promos');
        $this->assertSame(1, $code->refresh()->max_redemptions);
        $this->assertSame(1, $code->per_user_limit);
        $this->post($path, ['quantity' => 1] + $data)->assertRedirect();
        $url = "/admin/promos/batches/$code->batch_id/csv";
        $csv = $this->get($url)->assertOk()->assertDownload()->streamedContent();
        $this->assertSame(1001, substr_count($csv, "\n"));
        $this->assertStringContainsString($code->code, $csv);
        $this->assertStringNotContainsString(PromoCode::latest('id')->first()->code, $csv);
        $this->actingAs($this->customer)->get($url)->assertForbidden();
    }

    public function test_bulk_code_reserves_for_one_customer_and_can_only_be_redeemed_once(): void
    {
        $this->post('/logout');
        $this->registerVerified(['plan_id' => SubscriptionPlan::where('slug', 'free')->value('id'), 'name' => 'Second', 'email' => 'second@example.org', 'password' => 'sample-password', 'password_confirmation' => 'sample-password', 'category' => 'personal']);
        $other = User::where('email', 'second@example.org')->sole();
        $this->actingAs($this->admin)->post('/admin/promos/bulk', ['quantity' => 1, 'discount_type' => 'fixed', 'value' => '3.50', 'is_active' => 1])->assertRedirect();
        $code = PromoCode::sole();
        $path = "/dashboard/plans/{$this->pro->id}";
        $data = ['promo_code' => $code->code];
        $this->actingAs($this->customer)->post($path, $data)->assertRedirect('/dashboard/plans');
        $pending = $this->customer->billingWorkspace()->pendingSubscription;
        $this->actingAs($other)->post($path, $data)->assertSessionHasErrors('promo_code');
        $this->actingAs($this->admin)->get('/admin/promos')->assertSee('Reserved')->assertDontSee('User #');
        $this->actingAs($this->customer)->delete("/dashboard/plans/request/$pending->id")->assertRedirect('/dashboard/plans');
        $this->actingAs($other)->post($path, $data)->assertRedirect('/dashboard/plans');
        $pending = $other->billingWorkspace()->pendingSubscription;
        $this->actingAs($this->admin)->patch("/admin/plans/requests/$pending->id", ['decision' => 'decline'])->assertRedirect('/admin/plans');
        $this->actingAs($this->customer)->post($path, $data)->assertRedirect('/dashboard/plans');
        $pending = $this->customer->billingWorkspace()->pendingSubscription;
        $this->actingAs($this->admin)->patch("/admin/plans/requests/$pending->id", ['decision' => 'approve'])->assertRedirect('/admin/plans');
        $profile = route('admin.customers.show', $this->customer);
        foreach (['/admin/promos', "/admin/promos?batch=$code->batch_id"] as $list) {
            $this->get($list)->assertOk()->assertSee('Used up')->assertSee('Used by')
                ->assertSee('href="'.$profile.'">User #'.$this->customer->id.'</a>', false)
                ->assertDontSee("User #$other->id");
        }
        $this->get($profile)->assertOk()->assertSee($this->customer->email);
        $this->admin->revokePermissionTo('users.view');
        $this->get('/admin/promos')->assertOk()->assertDontSee('Used by')->assertDontSee($profile);
        $this->admin->givePermissionTo('users.view');
        $this->put("/admin/plans/customers/$other->id/assign", $data + ['plan_id' => $this->pro->id])->assertSessionHasErrors('promo_code');
        $this->actingAs($other)->post($path, $data)->assertSessionHasErrors('promo_code');
        $this->assertDatabaseCount('promo_redemptions', 1);
        $this->assertSame(1, $code->refresh()->redeemed_count);
    }
}
