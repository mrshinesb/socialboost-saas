<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use App\Services\EmailVerificationCodes;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCustomersTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role, array $permissions): User
    {
        $staff = User::factory()->create(['status' => 'active']);
        $staff->assignRole(Role::create(['name' => $role]));
        foreach ($permissions as $permission) {
            $staff->givePermissionTo(Permission::findOrCreate($permission));
        }
        $this->actingAs($staff);

        return $staff;
    }

    public function test_admin_can_verify_a_pending_customer_and_invalidate_the_code_once(): void
    {
        Notification::fake();
        Event::fake([Verified::class]);
        $customer = User::factory()->unverified()->create(['verification_required' => true, 'status' => 'active', 'category' => 'personal']);
        $other = User::factory()->create();
        $customer->sendEmailVerificationNotification();
        $code = Notification::sent($customer, VerifyEmailCode::class)->sole()->code;
        $this->actingAs($customer)->get('/dashboard')->assertRedirect('/email/verify');
        $admin = $this->staff('Admin', ['users.view', 'users.manage', 'audit.view']);
        $url = "/admin/customers/$customer->id";
        $this->get('/admin/customers?status=pending')->assertSee($customer->email)->assertDontSee($other->email);
        $this->get($url)->assertOk()->assertSee('Verify email manually');
        $this->patch("$url/verify-email", ['email' => $customer->email])->assertRedirect($url);
        $this->assertTrue($customer->refresh()->hasVerifiedEmail());
        $this->assertFalse(app(EmailVerificationCodes::class)->consume($customer, $code));
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'action' => 'customer.verify_email', 'subject_id' => $customer->id]);
        $this->get($url)->assertSee('Manually verified '.$customer->email)->assertDontSee('Verify email manually');
        $this->get('/admin/customers?status=pending')->assertDontSee($customer->email);
        $this->patch("$url/verify-email", ['email' => $customer->email])->assertSessionHasErrors('email');
        Event::assertDispatchedTimes(Verified::class, 1);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->actingAs($customer)->get('/dashboard')->assertOk();
    }

    public function test_manual_verification_rejects_unauthorized_or_ineligible_accounts(): void
    {
        $customer = User::factory()->unverified()->create(['verification_required' => true, 'status' => 'active']);
        $url = "/admin/customers/$customer->id/verify-email";
        $data = ['email' => $customer->email];
        $this->actingAs($customer)->patch($url, $data)->assertForbidden();
        $this->staff('Support Manager', ['users.view']);
        $this->get("/admin/customers/$customer->id")->assertDontSee('Verify email manually');
        $this->patch($url, $data)->assertForbidden();
        $admin = $this->staff('Admin', ['users.view', 'users.manage']);
        $this->patch("/admin/customers/$admin->id/verify-email", ['email' => $admin->email])->assertNotFound();
        $this->patch($url, ['email' => 'old@example.org'])->assertSessionHasErrors('email');
        $customer->update(['status' => 'suspended']);
        $this->patch($url, $data)->assertSessionHasErrors('email');
        $this->assertFalse($customer->refresh()->hasVerifiedEmail());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_admin_directory_and_customer_actions(): void
    {
        $admin = $this->staff('Admin', ['users.view', 'users.manage', 'audit.view']);
        $customer = User::factory()->create(['category' => 'cafe', 'status' => 'active']);
        $other = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $page = $customer->currentPage();
        $page->update(['display_name' => 'Sunrise Café', 'published' => true]);
        $url = "/admin/customers/$customer->id";
        $this->get('/admin/dashboard')->assertOk()->assertSee('Live pages')->assertSee('Sunrise Café');
        $this->get('/admin/customers')->assertOk()->assertDontSee($admin->email)->assertSee($other->email);
        $this->get('/admin/customers?category=cafe&status=live&q=Sunrise')->assertOk()->assertSee($customer->email)->assertDontSee($other->email);
        $this->get($url)->assertOk()->assertSee('Download QR')->assertSee('Suspend account');
        $this->get("$url/qr.png")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->patch($url, ['action' => 'status', 'status' => 'suspended'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Suspended account');
        $this->get($page->publicUrl())->assertNotFound();
        $this->get("$url/qr.png")->assertNotFound();
        $this->patch($url, ['action' => 'status', 'status' => 'active'])->assertRedirect($url);
        $this->get($page->publicUrl())->assertOk();
        $this->patch($url, ['action' => 'unpublish', 'page_id' => $other->currentPage()->id])->assertNotFound();
        $this->patch($url, ['action' => 'unpublish', 'page_id' => $page->id])->assertRedirect($url);
        $this->get($page->publicUrl())->assertNotFound();
        $this->patch($url, ['action' => 'category', 'category' => 'personal'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Changed category to Personal');
        $this->assertDatabaseCount('audit_logs', 4);
        $this->patch("/admin/customers/$admin->id", ['action' => 'status', 'status' => 'suspended'])->assertNotFound();
    }

    public function test_support_is_read_only_and_finance_cannot_browse_customers(): void
    {
        $customer = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $customer->currentPage()->update(['display_name' => 'Private page title']);
        $url = "/admin/customers/$customer->id";
        $this->staff('Support Manager', ['users.view']);
        $this->get($url)->assertOk()->assertDontSee('Suspend account')->assertDontSee('Private page title')->assertDontSee('Recent admin changes');
        $this->patch($url, ['action' => 'status', 'status' => 'suspended'])->assertForbidden();
        $this->staff('Finance Manager', ['payments.view']);
        $this->get('/admin/customers')->assertForbidden();
        $this->get($url)->assertForbidden();
        $this->get("$url/qr.png")->assertForbidden();
        $this->assertTrue($customer->refresh()->isActive());
    }
}
