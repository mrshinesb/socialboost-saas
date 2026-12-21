<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class TemplateImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private array $data = ['name' => 'Atelier', 'category' => 'personal', 'price' => '24.99'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->assignRole(Role::create(['name' => 'Admin']));
        $this->admin->givePermissionTo(Permission::create(['name' => 'settings.manage']));
    }

    private function archive(array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        $upload = UploadedFile::fake()->createWithContent('project.zip', file_get_contents($path));
        unlink($path);

        return $upload;
    }

    public function test_deleting_an_unused_import_removes_its_package(): void
    {
        $this->actingAs($this->admin)->post('/admin/templates/import', $this->data + [
            'archive' => $this->archive(['index.html' => '<body>Example</body>']),
        ])->assertSessionHasNoErrors();
        $template = PageTemplate::where('name', 'Atelier')->sole();
        $folder = 'templates/'.$template->package_id;
        Storage::disk('local')->assertExists($folder.'/page.html');
        $this->delete(route('admin.templates.destroy', $template))->assertSessionHas('saved');
        Storage::disk('local')->assertMissing($folder);
        $this->assertModelMissing($template);
    }

    public function test_admin_can_import_preview_and_publish_the_example(): void
    {
        $user = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $this->actingAs($user)->post('/admin/templates/import')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/templates/import')->assertOk()->assertSee('Download example ZIP');
        $upload = UploadedFile::fake()->createWithContent('atelier.zip', file_get_contents(public_path('atelier-template.zip')));
        $this->post('/admin/templates/import', $this->data + ['archive' => $upload])->assertSessionHasNoErrors();
        $template = PageTemplate::where('name', 'Atelier')->sole();
        $this->post('/admin/templates/import', $this->data + ['archive' => $upload])->assertSessionHasErrors('name');
        $this->assertSame(1, PageTemplate::where('name', 'Atelier')->count());
        $this->assertEquals(2499, $template->price_minor);
        $this->assertFalse((bool) $template->available);
        $this->get("/admin/templates/$template->id/edit")->assertOk()->assertSee('Preview template');
        $this->get("/admin/templates/$template->id/preview")->assertOk()->assertSee('Luna Studio')->assertSee('Field Notes')->assertSee($template->package_id)->assertSee('sandbox');
        $this->actingAs($user)->get('/dashboard/templates')->assertDontSee('Atelier');
        $this->actingAs($this->admin)->put("/admin/templates/$template->id", ['name' => 'Atelier', 'price' => '0', 'available' => 1])->assertSessionHasNoErrors();
        $this->actingAs($user)->post("/dashboard/templates/$template->id", ['action' => 'apply', 'price_minor' => 0])->assertRedirect('/dashboard/templates');
        $page = $user->currentPage();
        $page->update(['display_name' => 'Customer Studio', 'published' => true]);
        $page->items()->create(['title' => 'Portfolio example']);
        $this->post('/logout');
        $this->get($page->publicUrl())->assertOk()->assertSee('Customer Studio')->assertSee('Portfolio example');
    }

    public function test_invalid_archives_are_rejected_and_scripts_stripped(): void
    {
        $this->actingAs($this->admin);
        foreach ([['../index.html' => 'bad'], ['style.css' => 'body{}'], ['index.html' => '<script>bad()</script>']] as $files) {
            $this->post('/admin/templates/import', $this->data + ['archive' => $this->archive($files)])->assertSessionHasErrors('archive');
        }
        $this->assertDatabaseMissing('page_templates', ['name' => 'Atelier']);
        $zip = $this->archive(['site/index.html' => '<body onload="bad()"><script>bad()</script><p>{{name}}</p><img src="pic.png"></body>', 'site/pic.png' => 'sample', 'site/test.php' => 'ignored']);
        $this->post('/admin/templates/import', $this->data + ['archive' => $zip])->assertSessionHasNoErrors();
        $design = PageTemplate::where('name', 'Atelier')->sole();
        $this->get("/admin/templates/$design->id/preview")->assertOk()->assertDontSee('bad()')->assertSee('Luna Studio');
        $this->get("/template-assets/$design->package_id/1.png")->assertOk();
        $this->get("/template-assets/$design->package_id/page.html")->assertNotFound();
    }
}
