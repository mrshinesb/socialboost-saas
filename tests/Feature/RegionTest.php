<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\PromoCode;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create(['status' => 'active']);
        $admin->assignRole(Role::create(['name' => 'Admin']));
        $admin->givePermissionTo(Permission::create(['name' => 'settings.manage']));

        return $admin;
    }

    public function test_public_language_is_independent_of_dashboard_and_applies_to_previews(): void
    {
        $owner = User::factory()->create(['category' => 'personal', 'status' => 'active', 'username' => 'studio']);
        $this->actingAs($owner)->get('/dashboard/profile')->assertOk()->assertSee('Public profile language')->assertSee('Same as dashboard');
        $profile = ['display_name' => 'Studio', 'bio' => 'My original text', 'published' => 1];
        $this->put('/dashboard/profile', $profile + ['public_language' => 'es'])->assertSessionHasNoErrors();
        $this->get('/studio')->assertOk()->assertSee('lang="es"', false)->assertSee('Quién soy')->assertSee('My original text');
        $folio = PageTemplate::where('name', 'Paper Portfolio')->sole();
        $this->get(route('templates.preview', $folio))->assertOk()->assertSee('Quién soy')->assertSee('Vista previa');
        $this->get('/dashboard')->assertSee('lang="en"', false)->assertSee('Projects');
        $this->put('/dashboard/profile', $profile + ['public_language' => 'xx'])->assertSessionHasErrors('public_language');
        $this->put('/dashboard/preferences', ['language' => 'fr', 'currency' => null]);
        $this->get('/studio')->assertSee('Quién soy');
        $this->put('/dashboard/profile', $profile + ['public_language' => ''])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/studio')->assertOk()->assertSee('lang="fr"', false)->assertSee('Qui je suis');
    }

    public function test_public_shop_language_formats_prices_without_changing_currency(): void
    {
        $owner = User::factory()->create(['category' => 'cafe', 'status' => 'active', 'username' => 'beans']);
        $owner->currentPage()->items()->create(['title' => 'Latte', 'price' => '3.50', 'currency' => 'GBP']);
        $this->actingAs($owner)->put('/dashboard/profile', ['display_name' => 'Beans', 'public_language' => 'de', 'published' => 1]);
        $this->get('/dashboard')->assertSee('£3.50');
        $this->post('/logout');
        $this->get('/beans')->assertOk()->assertSee('Speisekarte')->assertSee('3,50 £');
    }

    public function test_shop_preferences_and_existing_item_currencies_follow_the_owner(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put('/admin/settings/region', ['language' => 'es', 'currency' => 'USD'])->assertRedirect('/admin/settings');
        $this->get('/admin/settings')->assertOk()->assertSee('Default shop currency');
        $shop = User::factory()->create(['category' => 'cafe', 'status' => 'active', 'username' => 'myshop']);
        $page = $shop->currentPage();
        $page->update(['published' => true]);
        $this->actingAs($shop)->post('/dashboard/items', ['title' => 'Coffee', 'price' => '5.00'])->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertOk()->assertSee('Mi tienda')->assertSee('5,00 $');
        $item = $page->items()->sole();
        $this->get('/dashboard/profile')->assertSee('Idioma y moneda');
        $this->put('/dashboard/preferences', ['language' => 'en', 'currency' => 'GBP'])->assertRedirect('/dashboard/profile');
        $this->post('/dashboard/items', ['title' => 'Tea', 'price' => '3.50'])->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertSee('My Shop')->assertSee('£3.50')->assertSee('$5.00');
        $this->put('/dashboard/items/'.$item->id, ['title' => 'Coffee', 'price' => '4.00', 'currency' => 'CHF'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get('/myshop')->assertOk()->assertSee('CHF 4.00')->assertSee('Menu');
        $this->actingAs($shop)->put('/dashboard/preferences', ['language' => null, 'currency' => null]);
        $this->get('/myshop')->assertSee('Menú')->assertSee('4,00 CHF')->assertSee('3,50 £');
    }

    public function test_registration_and_promos_remain_in_euros(): void
    {
        $plan = SubscriptionPlan::create(['name' => 'Plus', 'slug' => 'plus', 'price_minor' => 1200]);
        PromoCode::create(['code' => 'SAVE20', 'discount_type' => 'percentage', 'discount_value' => 20, 'plan_slugs' => ['plus']]);
        $this->actingAs($this->admin())->put('/admin/settings/region', ['language' => 'es', 'currency' => 'USD']);
        $this->post('/logout');
        $this->get('/register')->assertOk()->assertSee('Crea tu cuenta')->assertSee('12,00 €')->assertSee('Elige un plan');
        $this->postJson(route('register.promo'), ['plan_id' => $plan->id, 'promo_code' => 'SAVE20'])->assertOk()
            ->assertJsonPath('total_minor', 960)->assertJsonPath('message', 'Primer mes por 9,60 € · Ahorra 2,40 €');
        $this->assertSame('30,00 €', (new PageTemplate(['price_minor' => 3000]))->price());
    }

    public function test_verification_email_uses_the_site_language(): void
    {
        $this->actingAs($this->admin())->put('/admin/settings/region', ['language' => 'fr', 'currency' => 'GBP']);
        $this->post('/logout');
        $plan = SubscriptionPlan::create(['name' => 'Free', 'slug' => 'free']);
        $this->post('/register', $this->captchaFields() + [
            'name' => 'Alex', 'email' => 'alex@example.org', 'category' => 'personal',
            'password' => 'example-password', 'password_confirmation' => 'example-password', 'plan_id' => $plan->id,
        ])->assertRedirect('/email/verify');
        $mail = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('Votre code de vérification SocialBoost', $mail->getSubject());
        $this->assertStringContainsString('Ce code expire dans 10 minutes', $mail->getHtmlBody());
        $this->assertStringContainsString('Ce code expire dans 10 minutes', $mail->getTextBody());
    }

    public function test_languages_and_permissions(): void
    {
        $customer = User::factory()->create(['status' => 'active', 'category' => 'cafe']);
        $this->actingAs($customer)->put('/admin/settings/region')->assertForbidden();
        $this->put('/dashboard/preferences', ['language' => 'xx', 'currency' => 'XXX'])->assertSessionHasErrors(['language', 'currency']);
        $this->post('/dashboard/items', ['title' => 'Coffee', 'price' => '4', 'currency' => 'XXX'])->assertSessionHasErrors('currency');
        foreach (['it' => 'Il mio negozio', 'fr' => 'Ma boutique', 'de' => 'Mein Shop'] as $language => $label) {
            $this->put('/dashboard/preferences', ['language' => $language, 'currency' => 'PLN']);
            $this->get('/dashboard')->assertOk()->assertSee($label)->assertSee('lang="'.$language.'"', false);
        }
        $this->actingAs($this->admin())->put('/admin/settings/region', ['language' => 'xx', 'currency' => 'XXX'])
            ->assertSessionHasErrorsIn('region', ['language', 'currency']);
    }
}
