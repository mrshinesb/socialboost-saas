<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\UsernameReminder;
use App\Notifications\VerifyEmailCode;
use App\Services\Branding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->create(['status' => 'active', 'username' => 'testadmin']);
        $this->admin->assignRole(Role::create(['name' => 'Admin']));
        Permission::create(['name' => 'settings.manage']);
        $this->actingAs($this->admin);
    }

    public function test_settings_permission_and_image_validation(): void
    {
        $this->get('/admin/settings')->assertForbidden();
        $this->put('/admin/settings')->assertForbidden();
        $this->delete('/admin/settings/favicon')->assertForbidden();
        $this->admin->givePermissionTo('settings.manage');
        foreach ([
            UploadedFile::fake()->image('wide.jpg', 128, 64),
            UploadedFile::fake()->image('large.png', 128, 128)->size(2049),
            UploadedFile::fake()->createWithContent('logo.png', '<svg></svg>'),
        ] as $file) {
            $this->put('/admin/settings', ['favicon' => $file])->assertSessionHasErrors('favicon');
        }
        $this->assertFalse(app(Branding::class)->customized());
    }

    public function test_favicon_is_embedded_in_all_account_emails_and_can_be_restored(): void
    {
        $this->admin->givePermissionTo('settings.manage');
        $branding = app(Branding::class);
        $default = $branding->url();
        $this->get('/admin/settings')->assertOk()->assertSee($default);
        $this->put('/admin/settings', ['favicon' => UploadedFile::fake()->image('logo.jpg', 640, 640)])
            ->assertRedirect('/admin/settings');
        $this->assertNotSame($default, $branding->url());
        $this->get('/admin/settings')->assertSee($branding->url())->assertSee('Restore SocialBoost logo');
        $this->get($branding->url())->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(512, getimagesize($branding->path())[0]);
        $this->admin->notify(new VerifyEmailCode('012345'));
        $this->admin->notify(new UsernameReminder);
        $this->admin->sendPasswordResetNotification('test-token');
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(3, $messages);
        foreach ($messages as $sent) {
            $mail = $sent->getOriginalMessage();
            $mime = quoted_printable_decode($mail->toString());
            $this->assertCount(1, $mail->getAttachments());
            $logo = $mail->getAttachments()[0];
            $this->assertStringContainsString('cid:'.$logo->getContentId(), $mime);
            $this->assertSame(file_get_contents($branding->path()), $logo->getBody());
        }
        $this->delete('/admin/settings/favicon')->assertRedirect('/admin/settings');
        $this->assertSame($default, $branding->url());
    }
}
