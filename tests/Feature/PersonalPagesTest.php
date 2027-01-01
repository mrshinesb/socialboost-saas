<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PersonalPagesTest extends TestCase
{
    use RefreshDatabase;

    private function signInAs(User $user): void
    {
        auth()->forgetGuards();
        $this->withToken($user->createToken('test-device')->plainTextToken);
    }

    public function test_mywiki_entries_are_only_accessible_to_their_personal_owner(): void
    {
        $personal = User::factory()->create(['category' => 'personal']);
        $this->getJson('/api/v1/page/wiki')->assertUnauthorized();
        $this->signInAs($personal);

        $this->postJson('/api/v1/page/wiki', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);
        $id = $this->postJson('/api/v1/page/wiki', ['title' => 'Project notes', 'content' => "First line\nSecond line"])
            ->assertCreated()->json('data.id');
        $url = '/api/v1/page/wiki/'.$id;
        $this->getJson('/api/v1/page/wiki')->assertOk()->assertJsonPath('data.0.excerpt', 'First line Second line')
            ->assertJsonMissingPath('data.0.content');
        $this->getJson($url)->assertOk()->assertJsonPath('data.content', "First line\nSecond line");
        $this->putJson($url, ['title' => 'Updated', 'content' => 'Still private'])
            ->assertOk()->assertJsonPath('data.title', 'Updated');

        $this->signInAs(User::factory()->create(['category' => 'personal']));
        $this->getJson($url)->assertNotFound();
        $this->putJson($url, ['title' => 'Changed', 'content' => 'Wrong account'])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();

        $this->signInAs($personal);
        $this->putJson('/api/v1/page/category', ['category' => 'cafe'])->assertOk();
        auth()->forgetGuards();
        $this->getJson('/api/v1/page/wiki')->assertForbidden();
        $this->postJson('/api/v1/page/wiki', ['title' => 'Notes', 'content' => 'Test'])->assertForbidden();
        $this->putJson('/api/v1/page/category', ['category' => 'personal'])->assertOk();
        auth()->forgetGuards();
        $this->getJson($url)->assertOk()->assertJsonPath('data.content', 'Still private');
        $this->deleteJson($url)->assertNoContent();
        $this->getJson('/api/v1/page/wiki')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_visiting_card_only_shares_the_current_published_profile(): void
    {
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'studio']);
        $page = $owner->currentPage();
        $page->update(['display_name' => 'Studio', 'headline' => '<Design>', 'location' => 'Madrid']);
        $this->get($page->visitingCardUrl())->assertNotFound();

        $this->signInAs($owner);
        $this->getJson('/api/v1/page')->assertOk()->assertJsonPath('data.visiting_card_url', null);
        $this->get('/api/v1/page/visiting-card/qr.png')->assertNotFound();
        $page->update(['published' => true]);
        $this->getJson('/api/v1/page')->assertOk()->assertJsonPath('data.visiting_card_url', $page->visitingCardUrl());
        $this->get('/api/v1/page/visiting-card/qr.png')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->flushHeaders();
        auth()->forgetGuards();
        $this->get($page->visitingCardUrl())->assertOk()->assertSee('Studio')->assertSee('<Design>')
            ->assertDontSee('<Design>', false)->assertDontSee($owner->email);

        $owner->switchCategory('cafe');
        $cafe = $owner->currentPage();
        $this->get($cafe->visitingCardUrl())->assertNotFound();
        $cafe->update(['display_name' => 'Studio Café', 'published' => true]);
        $this->get($cafe->visitingCardUrl())->assertOk()->assertSee('Studio Café')->assertDontSee('<Design>');
        $this->get(route('page.legacy-card', ['page' => $page->public_id]))->assertNotFound();
        $this->get(route('page.visiting-card-qr', ['page' => $page->public_id]))->assertNotFound();

        $this->signInAs($owner);
        $this->getJson('/api/v1/page')->assertOk()->assertJsonPath('data.visiting_card_url', $cafe->visitingCardUrl());
        $this->get('/api/v1/page/visiting-card/qr.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_cafe_visiting_card_is_editable_on_web_and_mobile(): void
    {
        $owner = User::factory()->create(['category' => 'cafe', 'status' => 'active', 'username' => 'mycafe']);
        $page = $owner->currentPage();
        $logo = base64_encode(UploadedFile::fake()->image('logo.png', 32, 32)->get());
        $artwork = 'data:image/png;base64,'.$logo;

        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSee(route('visiting-card.manage'))->assertDontSee(route('wiki.manage'));
        $this->get(route('visiting-card.manage'))->assertOk()->assertSee(route('visiting-card.preview-qr'));
        $this->get(route('visiting-card.preview-qr'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->put(route('visiting-card.artwork.update'), ['visiting_card_artwork' => ['logo' => $logo]])
            ->assertRedirect(route('visiting-card.manage'));
        $this->put(route('personal-templates.update', 'visiting-card'), ['template' => 'paper'])
            ->assertRedirect(route('visiting-card.manage'));

        $this->signInAs($owner);
        $this->get('/api/v1/page/visiting-card/preview-qr.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson('/api/v1/page')->assertOk()
            ->assertJsonPath('data.visiting_card_artwork.logo', $artwork)
            ->assertJsonPath('data.visiting_card_template', 'paper')
            ->assertJsonPath('data.visiting_card_url', null);
        $this->putJson('/api/v1/page', [
            'display_name' => 'My Café', 'headline' => 'Coffee and pastries', 'bio' => 'Independent café',
            'location' => 'Madrid', 'address' => 'Calle Mayor 1', 'phone' => '+34 555 0100',
            'published' => true, 'visiting_card_artwork' => ['front' => $logo],
        ])->assertOk()->assertJsonPath('data.visiting_card_artwork.front', $artwork);
        $this->getJson('/api/v1/page/personal-templates')->assertOk()
            ->assertJsonPath('data.visiting-card.selected', 'paper')->assertJsonMissingPath('data.wiki');
        $this->putJson('/api/v1/page/personal-templates/wiki', ['template' => 'focus'])->assertForbidden();

        $this->flushHeaders();
        auth()->forgetGuards();
        $this->get('/mycafe')->assertOk()->assertSee($page->visitingCardUrl());
        $this->get($page->visitingCardUrl())->assertOk()->assertSee('Coffee and pastries')->assertSee($artwork);
        $this->get(route('page.visiting-card-qr', ['page' => $page->public_id]))
            ->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_named_card_and_wiki_routes_have_the_right_visibility(): void
    {
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'alex', 'status' => 'active']);
        $page = $owner->currentPage();
        $page->update(['display_name' => 'Studio', 'published' => true]);
        $owner->wikiEntries()->create(['title' => 'Notes', 'content' => '<strong>Private notes</strong>']);

        $this->assertSame(url('/alex/visitingcard'), $page->visitingCardUrl());
        $this->get('/alex/visitingcard')->assertOk()->assertSee('Studio');
        $this->get(route('page.legacy-card', ['page' => $page->public_id]))->assertRedirect('/alex/visitingcard');
        $this->get('/ALEX/visitingcard')->assertRedirect('/alex/visitingcard');
        $this->get('/alex/wiki')->assertRedirect('/login');

        $other = User::factory()->create(['category' => 'personal', 'username' => 'sam', 'status' => 'active']);
        $this->actingAs($other)->get('/alex/wiki')->assertNotFound()->assertDontSee('Private notes');
        $this->actingAs($owner)->get('/ALEX/wiki')->assertRedirect('/alex/wiki');
        $this->get('/alex/wiki')->assertOk()->assertSee('Notes')->assertSee('<strong>Private notes</strong>')
            ->assertDontSee('<strong>Private notes</strong>', false);
        $this->getJson('/api/v1/page')->assertOk()->assertJsonPath('data.wiki_url', url('/alex/wiki'))->assertJsonPath('data.wiki_title', 'alex Wiki');

        $owner->switchCategory('cafe');
        $this->get('/alex/visitingcard')->assertNotFound();
        $this->get('/alex/wiki')->assertForbidden();
    }

    public function test_signing_in_from_the_private_wiki_link_returns_the_owner_to_it(): void
    {
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'alex']);
        $this->get('/alex/wiki')->assertRedirect('/login');
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect('/alex/wiki');
        $this->get('/alex/wiki')->assertOk()->assertSee('alex Wiki');
    }

    public function test_personal_template_choices_are_independent_and_apply_to_the_web(): void
    {
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'alex', 'status' => 'active']);
        $owner->currentPage()->update(['published' => true]);
        $this->signInAs($owner);

        $base = '/api/v1/page/personal-templates';
        $this->getJson($base)->assertOk()
            ->assertJsonPath('data.visiting-card.selected', 'studio')
            ->assertJsonPath('data.wiki.selected', 'notebook');
        $this->putJson("$base/visiting-card", ['template' => 'library'])
            ->assertUnprocessable()->assertJsonValidationErrors('template');
        $this->putJson("$base/visiting-card", ['template' => 'midnight'])
            ->assertOk()->assertJsonPath('template', 'midnight');
        $this->putJson("$base/wiki", ['template' => 'library'])
            ->assertOk()->assertJsonPath('template', 'library');
        $this->getJson('/api/v1/page')->assertOk()
            ->assertJsonPath('data.visiting_card_template', 'midnight')
            ->assertJsonPath('data.wiki_template', 'library');

        $this->flushHeaders();
        auth()->forgetGuards();
        $this->get('/alex/visitingcard')->assertOk()->assertSee('visiting-card--midnight')
            ->assertDontSee('Save template');
        $this->actingAs($owner)->get('/alex/visitingcard')->assertOk()->assertSee('Save template');
        $this->get('/alex/wiki')->assertOk()->assertSee('wiki-template--library');
        $this->put('/dashboard/personal-templates/wiki', ['template' => 'focus'])->assertRedirect('/alex/wiki');
        $this->get('/alex/wiki')->assertOk()->assertSee('wiki-template--focus');
        $this->get('/alex/visitingcard')->assertOk()->assertSee('visiting-card--midnight');

        $this->signInAs(User::factory()->create(['category' => 'cafe']));
        $this->getJson($base)->assertOk()->assertJsonMissingPath('data.wiki');
        $this->putJson("$base/wiki", ['template' => 'focus'])->assertForbidden();
    }

    public function test_publishing_wiki_allows_public_reads_and_keeps_editing_owner_only(): void
    {
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'alex', 'status' => 'active']);
        $owner->currentPage()->update(['published' => true]);
        $this->get('/alex')->assertOk()->assertSee(url('/alex/visitingcard'))->assertDontSee(url('/alex/wiki'));
        $entry = $owner->wikiEntries()->create(['title' => 'Notes', 'content' => 'Personal notes']);
        $this->get('/alex/wiki')->assertRedirect('/login');
        $this->putJson('/api/v1/page/wiki/visibility', ['published' => true])->assertUnauthorized();

        $this->signInAs($owner);
        $this->getJson('/api/v1/page')->assertOk()->assertJsonPath('data.wiki_published', false);
        $this->putJson('/api/v1/page/wiki/visibility', ['published' => true])->assertOk()
            ->assertJsonPath('wiki_published', true)->assertJsonPath('wiki_url', url('/alex/wiki'));

        $this->flushHeaders();
        auth()->forgetGuards();
        $this->get('/alex')->assertOk()->assertDontSee(url('/alex/wiki'));
        $this->get('/alex/wiki')->assertOk()->assertSee('<h1>alex Wiki</h1>', false)
            ->assertSee('Personal notes')->assertDontSee('Edit entry');
        $this->get(route('wiki.edit', $entry))->assertRedirect('/login');
        $other = User::factory()->create(['category' => 'personal', 'username' => 'sam', 'status' => 'active']);
        $this->actingAs($other)->get(route('wiki.edit', $entry))->assertNotFound();
        $this->put(route('wiki.update', $entry), ['title' => 'Attempt', 'content' => 'Wrong account'])->assertNotFound();

        $this->actingAs($owner)->get('/alex/wiki')->assertOk()->assertSee('Edit entry');
        $this->get(route('wiki.edit', $entry))->assertOk()->assertSee('Personal notes');
        $this->put(route('wiki.update', $entry), ['title' => 'Notes', 'content' => 'Updated notes'])->assertRedirect('/alex/wiki');
        $this->get('/alex/wiki')->assertOk()->assertSee('Updated notes');
        $this->put(route('wiki.visibility'), ['published' => '0'])->assertRedirect('/alex/wiki');

        $this->actingAs($other)->get('/alex/wiki')->assertNotFound();
        $this->actingAs($owner)->get('/alex/wiki')->assertOk()->assertSee('Updated notes');
        $this->put(route('wiki.visibility'), ['published' => '1'])->assertRedirect('/alex/wiki');
        $owner->switchCategory('cafe');
        $this->assertDatabaseHas('customer_pages', ['user_id' => $owner->id, 'category' => 'personal', 'wiki_published' => false]);
    }

    public function test_web_dashboard_keeps_wiki_tools_off_the_main_navigation(): void
    {
        $owner = User::factory()->create(['category' => 'personal', 'username' => 'alex', 'status' => 'active']);
        $page = $owner->currentPage();
        $page->update(['display_name' => 'Alex Studio']);

        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSee(route('visiting-card.manage'))->assertDontSee(route('wiki.manage'));
        $this->get(route('visiting-card.manage'))->assertOk()
            ->assertSee('Alex Studio')->assertSee(route('profile'))->assertDontSee(route('visiting-card.qr'));
        $this->put(route('personal-templates.update', 'visiting-card'), ['template' => 'paper'])
            ->assertRedirect(route('visiting-card.manage'));
        $this->get(route('visiting-card.manage'))->assertOk()->assertSee('visiting-card--paper');
        $this->get(route('visiting-card.qr'))->assertNotFound();
        $page->update(['published' => true]);
        $this->get(route('visiting-card.manage'))->assertOk()
            ->assertSee($page->visitingCardUrl())->assertSee(route('visiting-card.qr'));
        $this->get(route('visiting-card.qr'))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->get(route('wiki.manage'))->assertOk()->assertSee(route('wiki.create'));
        $this->get(route('wiki.create'))->assertOk()->assertSee('New wiki entry');
        $this->post(route('wiki.store'), [])->assertSessionHasErrors(['title', 'content']);
        $this->post(route('wiki.store'), ['title' => 'Web notes', 'content' => 'Dashboard entry'])
            ->assertRedirect(route('wiki.manage'));
        $entry = $owner->wikiEntries()->sole();
        $this->get(route('wiki.manage'))->assertOk()->assertSee('Web notes')->assertSee(route('wiki.edit', $entry));
        $this->put(route('wiki.visibility'), ['published' => true])->assertRedirect('/alex/wiki');
        $this->get('/alex/wiki?view=public')->assertOk()->assertSee('Dashboard entry')->assertDontSee('Edit entry');
        $this->delete(route('wiki.destroy', $entry))->assertRedirect(route('wiki.manage'));
        $this->assertModelMissing($entry);

        $cafe = User::factory()->create(['category' => 'cafe', 'status' => 'active']);
        $this->actingAs($cafe)->get('/dashboard')->assertOk()
            ->assertSee(route('visiting-card.manage'))->assertDontSee(route('wiki.manage'));
        $this->get(route('visiting-card.manage'))->assertOk();
        $this->get(route('wiki.manage'))->assertForbidden();
    }
}
