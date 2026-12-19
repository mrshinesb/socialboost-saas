<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KineticTest extends TestCase
{
    use RefreshDatabase;

    private function clip(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('intro.mp4', file_get_contents(public_path('kinetic/reel.mp4')));
    }

    public function test_private_upload_preview_and_public_playback(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $page = $user->currentPage();
        $design = PageTemplate::where('layout', 'kinetic')->sole();
        $this->assertSame(3000, $design->price_minor);
        $this->get('/templates/kinetic')->assertOk()->assertSee('€30.00')->assertSee('Luna Studio')->assertSee('kinetic/reel.mp4');
        $this->actingAs($user)->get('/dashboard/templates')->assertSee('€30.00');
        $this->get('/dashboard/profile')->assertSee('Upload video');
        $this->post('/dashboard/profile/video', ['video' => $this->clip()])->assertSessionHasNoErrors()->assertRedirect('/dashboard/profile');
        $file = $page->refresh()->profile_video;
        Storage::disk('local')->assertExists($file);
        $url = route('page.video', $page->public_id);
        $this->get("/dashboard/templates/$design->id/preview")->assertOk()->assertSee($url)->assertSee('intro-film');
        $this->post("/dashboard/templates/$design->id", ['price_minor' => 3000, 'action' => 'apply'])->assertForbidden();
        $design->orders()->create(['user_id' => $user->id, 'price_minor' => 3000, 'status' => 'approved']);
        $this->post("/dashboard/templates/$design->id", ['price_minor' => 3000, 'action' => 'apply'])->assertRedirect();
        $this->post('/logout');
        $this->get($url)->assertNotFound();
        $page->update(['published' => true]);
        $this->get($page->publicUrl())->assertOk()->assertSee($url);
        $this->get($url, ['Range' => 'bytes=0-127'])->assertStatus(206)->assertHeader('Content-Type', 'video/mp4');
        $page->refresh()->template()->dissociate()->save();
        $this->get($url)->assertNotFound();
        $this->actingAs($user)->delete('/dashboard/profile/video')->assertRedirect('/dashboard/profile');
        Storage::disk('local')->assertMissing($file);
    }

    public function test_video_rejects_bad_files_and_cafe_accounts(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $this->actingAs($user);
        $this->post('/dashboard/profile/video', ['video' => UploadedFile::fake()->create('big.mp4', 5000, 'video/mp4')])->assertSessionHasErrors('video');
        $this->post('/dashboard/profile/video', ['video' => UploadedFile::fake()->createWithContent('bad.mp4', 'invalid')])->assertSessionHasErrors('video');
        $long = UploadedFile::fake()->createWithContent('long.mp4', file_get_contents(base_path('tests/Fixtures/over-five-seconds.mp4')));
        $this->post('/dashboard/profile/video', ['video' => $long])->assertSessionHasErrors(['video' => 'Choose a playable H.264 MP4 video up to 5 seconds long.']);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $user->switchCategory('cafe');
        $this->get('/dashboard/templates')->assertDontSee('Kinetic');
        $this->post('/dashboard/profile/video', ['video' => $this->clip()])->assertForbidden();
    }
}
