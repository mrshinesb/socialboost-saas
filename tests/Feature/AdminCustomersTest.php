<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
