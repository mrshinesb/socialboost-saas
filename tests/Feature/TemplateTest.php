<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\PortfolioDesign;
use App\Models\TemplateOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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
        $this->folio = PageTemplate::create(['name' => 'Folio', 'layout' => 'editorial', 'category' => 'personal', 'palette' => 'clay', 'price_minor' => 900]);
        $this->actingAs($this->customer);
    }

    public function test_only_template_managers_can_delete_unused_designs_and_their_files(): void
    {
        $disk = Storage::fake('local');
        $template = PageTemplate::create(['name' => 'Extra Paper', 'layout' => 'paper', 'category' => 'personal', 'palette' => 'clay']);
        $path = route('admin.templates.destroy', $template);
        $disk->put('paper/demo.jpg', 'sample');
        $disk->put('paper/other.jpg', 'unrelated');
        PortfolioDesign::create(['page_template_id' => $template->id, 'settings' => ['photos' => ['about' => 'paper/demo.jpg', 'contact' => null]]]);
        $this->delete($path)->assertForbidden();
        $support = User::factory()->create(['status' => 'active']);
        $support->assignRole(Role::create(['name' => 'Support Manager']));
        $this->actingAs($support)->delete($path)->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/templates')->assertSee('Delete template')->assertSee('Confirm deletion')->assertSee('action="'.$path.'"', false);
        $this->delete($path)->assertRedirect('/admin/templates')->assertSessionHas('saved');
        $this->assertModelMissing($template);
        $this->assertDatabaseCount('portfolio_designs', 0);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $this->admin->id, 'subject_id' => $template->id, 'action' => 'template.deleted']);
        $disk->assertMissing('paper/demo.jpg');
        $disk->assertExists('paper/other.jpg');
        $this->delete($path)->assertNotFound();
        $this->actingAs($this->customer)->get('/dashboard/templates')->assertDontSee('Extra Paper');
    }

    public function test_deletion_rechecks_defaults_assignments_orders_and_saved_designs(): void
    {
        $this->actingAs($this->admin);
        $default = PageTemplate::where('name', 'Paper Portfolio')->sole();
        $ordered = PageTemplate::create(['name' => 'Bistro', 'layout' => 'editorial', 'category' => 'cafe', 'palette' => 'clay', 'price_minor' => 900]);
        $paper = PageTemplate::create(['name' => 'Extra Paper', 'layout' => 'paper', 'category' => 'personal', 'palette' => 'clay']);
        $page = $this->customer->currentPage();
        $page->template()->associate($this->folio)->save();
        $ordered->orders()->create(['user_id' => $this->customer->id, 'price_minor' => 900, 'status' => 'pending']);
        PortfolioDesign::create(['page_template_id' => $paper->id, 'customer_page_id' => $page->id, 'settings' => []]);
        foreach ([$default, $ordered, $paper, $this->folio] as $protected) {
            $url = route('admin.templates.destroy', $protected);
            $this->get('/admin/templates')->assertDontSee('action="'.$url.'"', false);
            $this->from('/admin/templates')->delete($url)->assertSessionHasErrors('template');
            $this->assertModelExists($protected);
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_both_categories_can_preview_and_apply_every_available_design(): void
    {
        $templates = PageTemplate::where('available', true)->get();
        foreach (['personal', 'cafe'] as $category) {
            $user = User::factory()->create(['category' => $category, 'status' => 'active', 'username' => 'sample_'.$category]);
            $page = $user->currentPage();
            $page->update(['published' => true]);
            $page->items()->create(['title' => 'My original item', 'price' => $category === 'cafe' ? 4.50 : null, 'currency' => 'GBP']);
            $catalog = $this->actingAs($user)->get('/dashboard/templates')->assertOk()->assertSee('All templates');
            $this->assertSame(1, substr_count($catalog->getContent(), 'class="current-design"'));
            foreach ($templates as $template) {
                $catalog->assertSee($template->name);
                $base = "/dashboard/templates/$template->id";
                $preview = $this->get("$base/preview")->assertOk()->assertSee('My original item')
                    ->assertDontSee('class="public-profile-footer"', false);
                if ($category === 'cafe') {
                    $preview->assertSee('£4.50');
                }
                $data = ['action' => 'apply', 'price_minor' => $template->price_minor];
                if ($template->price_minor) {
                    $this->post($base, $data)->assertForbidden();
                    $template->orders()->create(['user_id' => $user->id, 'status' => 'approved', 'price_minor' => $template->price_minor]);
                }
                $this->post($base, $data)->assertRedirect('/dashboard/templates');
                $this->assertSame($template->id, $page->refresh()->page_template_id);
                $live = $this->get($page->publicUrl())->assertOk()->assertSee('My original item')
                    ->assertSeeInOrder([
                        '<footer class="public-profile-footer">',
                        'href="'.e($page->visitingCardUrl()).'"',
                        'href="'.e(route('customer.privacy')).'"',
                        'href="'.e(route('customer.support')).'"',
                        '</footer>',
                    ], false);
                if ($category === 'cafe') {
                    $live->assertSee('£4.50');
                }
                if ($template->layout === 'paper') {
                    $this->get("$base/paper")->assertOk()->assertSee($category === 'cafe' ? 'Customize menu' : 'Customize portfolio');
                }
            }
            $this->assertSame($category, $user->refresh()->category);
        }
    }

    public function test_private_preview_and_paid_unlock_preserve_content_and_qr(): void
    {
        $page = $this->customer->currentPage();
        $page->items()->create(['title' => 'First project']);
        $url = $page->publicUrl();
        $path = "/dashboard/templates/{$this->folio->id}";
        $this->get('/dashboard/templates')->assertOk()->assertSee('€9.00')->assertSee('Café Sol');
        $this->get("$path/preview")->assertOk()->assertSee('First project')->assertSee('theme-editorial');
        $this->get($url)->assertNotFound();
        $page->update(['published' => true]);
        $this->get($url)->assertSee('theme-paper');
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
        $this->actingAs($this->customer)->get($url)->assertSee('theme-paper');
        $this->post($path, ['action' => 'apply', 'price_minor' => 900])->assertRedirect('/dashboard/templates');
        $this->get($url)->assertSee('theme-editorial')->assertSee('First project')->assertDontSee('Preview ·');
        $free = PageTemplate::where('name', 'Paper Portfolio')->sole();
        $this->post("/dashboard/templates/$free->id", ['action' => 'apply', 'price_minor' => 0])->assertRedirect('/dashboard/templates');
        $this->get($url)->assertSee('theme-paper');
        $this->folio->update(['available' => false]);
        $this->get('/dashboard/templates')->assertSee('Unlocked');
        $this->post($path, ['action' => 'apply', 'price_minor' => 900])->assertRedirect('/dashboard/templates');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_template_controls_and_cross_category_access(): void
    {
        $this->get('/admin/templates')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/templates/create')->assertOk();
        $data = ['category' => 'cafe', 'name' => 'Marine', 'layout' => 'night', 'palette' => 'sea', 'price' => '12.95', 'available' => 1];
        $this->post('/admin/templates', $data)->assertRedirect('/admin/templates');
        $design = PageTemplate::where('name', 'Marine')->sole();
        $this->assertEquals(1295, $design->price_minor);
        $this->get("/admin/templates/$design->id/preview")->assertOk()->assertSee('Flat white');
        $this->get("/admin/templates/$design->id/edit")->assertOk();
        $this->actingAs($this->customer)->get("/dashboard/templates/$design->id/preview")->assertOk();
        $this->post("/dashboard/templates/$design->id", ['action' => 'request', 'price_minor' => 1295])->assertRedirect();
        $this->delete('/dashboard/templates/orders/'.TemplateOrder::sole()->id)->assertRedirect();
        $this->customer->switchCategory('cafe');
        $this->get('/dashboard/templates')->assertSee('Marine')->assertSee('Folio');
        $this->post("/dashboard/templates/$design->id", ['action' => 'request', 'price_minor' => 1295])->assertRedirect();
        $order = TemplateOrder::where('status', 'pending')->sole();
        $this->delete("/dashboard/templates/orders/$order->id")->assertRedirect();
        $this->actingAs($this->admin)->put("/admin/templates/$design->id", ['available' => 0] + $data)->assertRedirect('/admin/templates');
        $this->actingAs($this->customer)->get('/dashboard/templates')->assertDontSee('Marine');
    }
}
