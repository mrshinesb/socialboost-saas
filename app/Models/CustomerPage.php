<?php

namespace App\Models;

use App\Support\PersonalPageTemplates;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Model;

class CustomerPage extends Model
{
    protected $fillable = ['category', 'public_id', 'display_name', 'headline', 'bio', 'website', 'location', 'address', 'phone', 'brand_line', 'tagline', 'public_language', 'published', 'visiting_card_artwork'];

    protected $casts = ['visiting_card_artwork' => 'array'];

    public function visitingCardPhoto(string $side): ?string
    {
        return $this->visiting_card_artwork[$side] ?? $this->visiting_card_artwork['logo'] ?? null;
    }

    protected static function booted(): void
    {
        static::creating(function (self $page) {
            $page->page_template_id ??= PageTemplate::where('category', $page->category)
                ->where('is_default', true)->value('id');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function template()
    {
        return $this->belongsTo(PageTemplate::class, 'page_template_id');
    }

    public function items()
    {
        return $this->hasMany(PageItem::class)->orderByDesc('id');
    }

    public function cafe(): bool
    {
        return $this->category === 'cafe';
    }

    public function visible(): bool
    {
        return $this->published && $this->user->isActive() && $this->category === $this->user->category && ! $this->user->isAdmin();
    }

    public function qrResponse(?string $url = null)
    {
        $png = (new Writer(new GDLibRenderer(900)))->writeString($url ?? $this->publicUrl());

        return response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store']);
    }

    public function publicUrl(): string
    {
        return $this->user->hasPublicUsername()
            ? route('page.show', ['username' => $this->user->username])
            : route('page.legacy', $this->public_id);
    }

    public function visitingCardUrl(): string
    {
        return $this->user->hasPublicUsername()
            ? route('page.visiting-card', ['username' => $this->user->username])
            : route('page.legacy-card', ['page' => $this->public_id]);
    }

    public function wikiUrl(): string
    {
        return route('page.wiki', ['username' => $this->user->username]);
    }

    public function wikiTitle(): string
    {
        return $this->user->hasPublicUsername()
            ? __(':username Wiki', ['username' => $this->user->username])
            : __('Wiki');
    }

    public static function personalTemplateColumn(string $kind): string
    {
        return str_replace('-', '_', $kind).'_template';
    }

    public function personalTemplate(string $kind): string
    {
        $options = PersonalPageTemplates::OPTIONS[$kind];
        $selected = $this->{self::personalTemplateColumn($kind)};

        return array_key_exists($selected ?? '', $options) ? $selected : array_key_first($options);
    }
}
