<?php

namespace Tests\Feature;

use App\Models\PageTemplate;
use App\Models\User;
use App\Services\ProfileVideo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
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
        $design = PageTemplate::create(['name' => 'Kinetic', 'layout' => 'kinetic', 'category' => 'personal', 'palette' => 'ember', 'price_minor' => 3000]);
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

    private function sample(string $extension, int $seconds = 1): UploadedFile
    {
        $path = Storage::disk('local')->path("sample.$extension");
        (new Process([ProfileVideo::binary('ffmpeg'), '-v', 'error', '-f', 'lavfi',
            '-i', 'testsrc2=size=128x96:rate=25', '-t', (string) $seconds, '-threads', '1', '-y', $path]))->mustRun();

        return UploadedFile::fake()->createWithContent("sample.$extension", file_get_contents($path));
    }

    public static function formatGroups(): array
    {
        return array_map(fn ($group) => [$group], array_chunk(ProfileVideo::extensions(), 8));
    }

    #[DataProvider('formatGroups')]
    public function test_common_formats_are_converted_to_playable_mp4_and_replaced_safely(array $extensions): void
    {
        $disk = Storage::fake('local');
        $user = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $this->actingAs($user)->get('/dashboard/profile')->assertSee('image/gif')->assertSee('.mov');
        $page = $user->currentPage();
        foreach ($extensions as $extension) {
            $previous = $page->profile_video;
            $this->post('/dashboard/profile/video', ['video' => $this->sample($extension)])->assertRedirect('/dashboard/profile')->assertSessionHasNoErrors();
            $file = $page->refresh()->profile_video;
            $this->assertStringEndsWith('.mp4', $file);
            $probe = new Process([ProfileVideo::binary('ffprobe'), '-v', 'error', '-select_streams', 'v:0',
                '-show_entries', 'stream=codec_name,pix_fmt,duration', '-of', 'json', $disk->path($file)]);
            $stream = json_decode($probe->mustRun()->getOutput(), true)['streams'][0];
            $this->assertSame('h264', $stream['codec_name']);
            $this->assertSame('yuv420p', $stream['pix_fmt']);
            $this->assertEqualsWithDelta(1, (float) $stream['duration'], 0.1, $extension);
            if ($previous) {
                $disk->assertMissing($previous);
            }
        }
        $this->post('/dashboard/profile/video', ['video' => $this->sample('gif', 6)])->assertSessionHasErrors('video');
        $this->assertSame($file, $page->refresh()->profile_video);
        $disk->assertExists($file);
    }

    public function test_video_rejects_bad_files_and_allows_cafe_accounts(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['category' => 'personal', 'status' => 'active']);
        $this->actingAs($user);
        $this->post('/dashboard/profile/video', ['video' => UploadedFile::fake()->create('big.mp4', 5000, 'video/mp4')])->assertSessionHasErrors('video');
        $this->post('/dashboard/profile/video', ['video' => UploadedFile::fake()->createWithContent('bad.mp4', 'invalid')])->assertSessionHasErrors('video');
        $long = UploadedFile::fake()->createWithContent('long.mp4', file_get_contents(base_path('tests/Fixtures/over-five-seconds.mp4')));
        $this->post('/dashboard/profile/video', ['video' => $long])->assertSessionHasErrors(['video' => 'Choose a playable video or GIF up to 5 seconds and 5 MB.']);
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $user->switchCategory('cafe');
        PageTemplate::create(['name' => 'Kinetic', 'layout' => 'kinetic', 'category' => 'personal', 'palette' => 'ember', 'price_minor' => 3000]);
        $this->get('/dashboard/templates')->assertSee('Kinetic');
        $this->get('/dashboard/profile')->assertSee('Upload video');
        $this->post('/dashboard/profile/video', ['video' => $this->clip()])->assertRedirect('/dashboard/profile')->assertSessionHasNoErrors();
        $this->get(route('page.video', $user->currentPage()->public_id))->assertOk();
    }
}
