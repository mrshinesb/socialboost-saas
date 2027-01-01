<?php

namespace App\Models;

use App\Services\EmailVerificationCodes;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'status', 'category', 'username'];

    protected $hidden = ['password', 'remember_token', 'social_id', 'social_provider', 'verification_required', 'share_profile_visits'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'share_profile_visits' => 'boolean'];
    }

    public const ADMIN_ROLES = ['Super Admin', 'Admin', 'Finance Manager', 'Support Manager'];

    public const RESERVED_USERNAMES = [
        'admin', 'api', 'auth', 'build', 'dashboard', 'email', 'kinetic', 'login',
        'logout', 'media', 'reels', 'register', 'sanctum', 'storage', 'templates',
    ];

    public function hasPublicUsername(): bool
    {
        return preg_match('/^[a-z0-9_]{3,32}$/D', (string) $this->username)
            && ! in_array($this->username, self::RESERVED_USERNAMES, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(self::ADMIN_ROLES);
    }

    public function scopeCustomers($query)
    {
        return $query->whereDoesntHave('roles', fn ($roles) => $roles->whereIn('name', self::ADMIN_ROLES));
    }

    public function pages()
    {
        return $this->hasMany(CustomerPage::class);
    }

    public function wikiEntries()
    {
        return $this->hasMany(WikiEntry::class);
    }

    public function scopePublished($query)
    {
        return $query->where('users.status', 'active')->whereHas('pages', fn ($pages) => $pages
            ->whereColumn('customer_pages.category', 'users.category')->where('published', true));
    }

    public function switchCategory(string $category): void
    {
        if ($category !== $this->category) {
            DB::transaction(function () use ($category) {
                $this->update(['category' => $category]);
                $this->pages()->update(['published' => false, 'wiki_published' => false]);
            });
        }
    }

    public function currentPage(): CustomerPage
    {
        return $this->pages()->firstOrCreate(
            ['category' => $this->category],
            [
                'public_id' => Str::uuid()->toString(),
                'display_name' => $this->name,
                'headline' => '',
                'bio' => '',
                'location' => '',
            ]
        );
    }

    public function activeWorkspaces()
    {
        return $this->workspaces()->wherePivot('status', 'active')->where('workspaces.status', 'active');
    }

    public function billingWorkspace()
    {
        return $this->ownedWorkspaces()->oldest('id')->first();
    }

    public function ownedWorkspaces()
    {
        return $this->hasMany(Workspace::class, 'owner_id');
    }

    public function workspaces()
    {
        return $this->belongsToMany(Workspace::class, 'workspace_members')
            ->withPivot(['role', 'status'])->withTimestamps();
    }

    public function sendEmailVerificationNotification(): void
    {
        app(EmailVerificationCodes::class)->send($this);
    }

    public function needsVerification(): bool
    {
        return $this->verification_required && ! $this->hasVerifiedEmail();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
