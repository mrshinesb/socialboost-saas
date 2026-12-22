<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private array $registration = [
        'name' => 'Sam',
        'email' => 'sam@example.org',
        'category' => 'personal',
        'password' => 'example-password',
        'password_confirmation' => 'example-password',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->registration['plan_id'] = SubscriptionPlan::create(['name' => 'Free', 'slug' => 'free'])->id;
    }

    public function test_public_username_links_and_legacy_links_follow_page_visibility(): void
    {
        $this->post('/register', $this->registration + ['username' => 'Login'] + $this->captchaFields())
            ->assertSessionHasErrors('username');
        $this->registerVerified($this->registration + ['username' => 'Sam_42']);
        $page = User::sole()->currentPage();
        $legacy = '/p/'.$page->public_id;
        $this->assertSame(url('/sam_42'), $page->publicUrl());
        $this->get('/sam_42')->assertNotFound();
        $this->get($legacy)->assertNotFound();
        $page->update(['published' => true]);
        $this->get('/dashboard/qr')->assertOk()->assertSee(url('/sam_42'));
        $this->post('/logout');
        $this->get($legacy)->assertRedirect('/sam_42');
        $this->get('/Sam_42')->assertRedirect('/sam_42');
        $this->get('/sam_42')->assertOk();
        $page->user->update(['category' => 'cafe']);
        $this->get($legacy)->assertNotFound();
        $this->get('/sam_42')->assertNotFound();
        $this->assertDatabaseCount('customer_pages', 1);
    }

    public function test_customer_pages_do_not_link_to_admin_sign_in(): void
    {
        foreach (['/login', '/register'] as $path) {
            $this->get($path)->assertOk()
                ->assertDontSee('Admin sign in')
                ->assertDontSee(route('admin.login'));
        }

        $this->get('/admin/login')->assertOk()->assertSee('Administrator sign in');

        $this->registerVerified($this->registration);
        $this->get('/dashboard')->assertOk()
            ->assertDontSee('Admin sign in')
            ->assertDontSee(route('admin.login'));
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_customer_using_admin_login_reaches_only_the_customer_dashboard(): void
    {
        $this->registerVerified($this->registration);
        $this->post('/logout');
        $this->get('/admin/login')->assertOk()->assertSee('Customer sign in');
        $this->post('/admin/login', $this->registration)->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Portfolio');
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_portfolio_is_private_until_published_and_qr_is_a_png(): void
    {
        Storage::fake('local');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/register')->assertOk()->assertSee('Account category');
        $this->registerVerified($this->registration);
        $this->get('/dashboard')->assertOk()->assertSee('Profile Settings')->assertSee('My QR')->assertDontSee('My Shop');
        $this->get('/dashboard/profile')->assertOk()->assertSee('Professional headline');
        $this->post('/dashboard/items', ['title' => 'Spring', 'photo' => UploadedFile::fake()->image('test.jpg')])->assertRedirect('/dashboard');
        $page = User::sole()->currentPage();
        $photo = route('items.photo', $page->items()->sole());
        $this->get($page->publicUrl())->assertNotFound();
        $this->get('/dashboard/qr')->assertOk()->assertSee('Download QR');
        $png = $this->get('/dashboard/qr.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(900, getimagesizefromstring($png->getContent())[0]);
        $this->put('/dashboard/profile', ['display_name' => 'Sam Studio', 'published' => 1])->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->get($page->publicUrl())->assertOk()->assertSee('Spring')->assertSee('Sam Studio')->assertDontSee('sam@example.org')->assertDontSee('Remove');
        $this->get($photo)->assertOk();
        $this->post('/login', $this->registration)->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Spring');
        $this->put('/dashboard/profile', ['display_name' => 'Sam Studio', 'published' => 0]);
        $this->post('/logout');
        $this->get($photo)->assertNotFound();
    }

    public function test_cafe_menu_is_separate_from_personal_projects(): void
    {
        $this->registerVerified(['category' => 'cafe'] + $this->registration);
        $this->get('/dashboard')->assertOk()->assertSee('My Shop')->assertSee('Profile')->assertSee('My QR')->assertDontSee('Portfolio');
        $this->get('/dashboard/profile')->assertOk()->assertSee('Opening hours');
        $this->post('/dashboard/items', ['title' => 'Coffee'])->assertSessionHasErrors('price');
        $this->post('/dashboard/items', ['title' => 'Coffee', 'price' => '2.50'])->assertRedirect('/dashboard');
        $page = User::sole()->currentPage();
        $id = $page->items()->sole()->id;
        $this->get("/dashboard?edit=$id")->assertOk()->assertSee('Edit menu item');
        $this->put("/dashboard/items/$id", ['title' => 'Latte', 'price' => '3.50'])->assertRedirect('/dashboard');
        $this->put('/dashboard/profile', ['display_name' => 'Café Sam', 'published' => 1]);
        $this->get($page->publicUrl())->assertOk()->assertSee('Latte')->assertSee('€3.50');
        $this->put('/dashboard/category', ['category' => 'personal']);
        $this->get('/dashboard')->assertSee('Portfolio')->assertDontSee('Latte');
        $this->get($page->publicUrl())->assertNotFound();
        $this->put('/dashboard/category', ['category' => 'cafe']);
        $this->get('/dashboard')->assertSee('Latte');
        $this->delete("/dashboard/items/$id")->assertRedirect('/dashboard');
        $this->assertDatabaseCount('page_items', 0);
    }

    public function test_customer_cannot_manage_another_users_content(): void
    {
        $this->registerVerified($this->registration);
        $this->post('/dashboard/items', ['title' => 'Private project']);
        $id = User::sole()->currentPage()->items()->sole()->id;
        $this->actingAs(User::factory()->create(['category' => 'personal', 'status' => 'active']));
        $this->get("/dashboard?edit=$id")->assertNotFound();
        $this->put("/dashboard/items/$id", ['title' => 'Change'])->assertNotFound();
        $this->delete("/dashboard/items/$id")->assertNotFound();
        $this->get('/dashboard')->assertDontSee('Private project');
    }

    public function test_registration_validation_and_disabled_login(): void
    {
        $this->post('/register', ['password_confirmation' => 'bad'] + $this->registration)
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('workspaces', 0);
        User::factory()->create(['email' => $this->registration['email'], 'status' => 'inactive']);
        $this->post('/register', $this->registration + $this->captchaFields())->assertSessionHasErrors('email');
        $this->post('/login', ['password' => 'password'] + $this->registration)->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
