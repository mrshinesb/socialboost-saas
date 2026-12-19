<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\TemplateOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TemplateTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $admin;

    private PageTemplate $folio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customer = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $this->admin = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $this->admin->assignRole(Role::create(['name' => 'Admin']));
        $this->admin->givePermissionTo(Permission::create(['name' => 'settings.manage']));
        $this->folio = PageTemplate::where('name', 'Folio')->sole();
        $this->actingAs($this->customer);
    }

    public function test_private_preview_and_paid_unlock_preserve_content_and_qr(): void
    {
        $page = $this->customer->currentPage();
        $page->items()->create(['title' => 'First project']);
        $url = $page->publicUrl();
        $path = "/dashboard/templates/{$this->folio->id}";
        $this->get('/dashboard/templates')->assertOk()->assertSee('€9.00')->assertDontSee('Bistro');
        $this->get("$path/preview")->assertOk()->assertSee('First project')->assertSee('theme-editorial');
        $this->get($url)->assertNotFound();
        $page->update(['published' => true]);
        $this->get($url)->assertSee('theme-classic');
        $this->post($path, ['action' => 'apply', 'price_minor' => 0])->assertForbidden();
        $this->post($path, ['action' => 'request', 'price_minor' => 1])->assertSessionHasErrors('template');
        $request = ['action' => 'request', 'price_minor' => 900];
        $this->post($path, $request)->assertRedirect('/dashboard/templates');
        $this->post($path, $request)->assertSessionHasErrors('template');
        $this->get('/dashboard/templates')->assertSee('Withdraw request');
        $order = TemplateOrder::sole();
        $review = "/admin/templates/orders/$order->id";
        $this->patch($review, ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/templates')->assertOk()->assertSee('Approve unlock');
        $this->patch($review, ['decision' => 'approved'])->assertRedirect('/admin/templates');
        $this->patch($review, ['decision' => 'declined'])->assertNotFound();
        $this->actingAs($this->customer)->get($url)->assertSee('theme-classic');
        $this->post($path, ['action' => 'apply', 'price_minor' => 900])->assertRedirect('/dashboard/templates');
        $this->get($url)->assertSee('theme-editorial')->assertSee('First project')->assertDontSee('Preview ·');
        $free = PageTemplate::where('name', 'Studio')->sole();
        $this->post("/dashboard/templates/$free->id", ['action' => 'apply', 'price_minor' => 0])->assertRedirect('/dashboard/templates');
        $this->get($url)->assertSee('theme-classic');
        $this->folio->update(['available' => false]);
        $this->get('/dashboard/templates')->assertSee('Unlocked');
        $this->post($path, ['action' => 'apply', 'price_minor' => 900])->assertRedirect('/dashboard/templates');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_template_controls_and_category_boundaries(): void
    {
        $this->get('/admin/templates')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/templates/create')->assertOk();
        $data = ['category' => 'cafe', 'name' => 'Marine', 'layout' => 'night', 'palette' => 'sea', 'price' => '12.95', 'available' => 1];
        $this->post('/admin/templates', $data)->assertRedirect('/admin/templates');
        $design = PageTemplate::where('name', 'Marine')->sole();
        $this->assertEquals(1295, $design->price_minor);
        $this->get("/admin/templates/$design->id/preview")->assertOk()->assertSee('Flat white');
        $this->get("/admin/templates/$design->id/edit")->assertOk();
        $this->actingAs($this->customer)->get("/dashboard/templates/$design->id/preview")->assertNotFound();
        $this->post("/dashboard/templates/$design->id", ['action' => 'request', 'price_minor' => 1295])->assertNotFound();
        $this->customer->switchCategory('cafe');
        $this->get('/dashboard/templates')->assertSee('Marine')->assertDontSee('Folio');
        $this->post("/dashboard/templates/$design->id", ['action' => 'request', 'price_minor' => 1295])->assertRedirect();
        $order = TemplateOrder::sole();
        $this->delete("/dashboard/templates/orders/$order->id")->assertRedirect();
        $this->actingAs($this->admin)->put("/admin/templates/$design->id", ['available' => 0] + $data)->assertRedirect('/admin/templates');
        $this->actingAs($this->customer)->get('/dashboard/templates')->assertDontSee('Marine');
    }
}
