<?php

namespace App\Models;

use App\Services\Region;
use Illuminate\Database\Eloquent\Model;

class PageTemplate extends Model
{
    public const LAYOUTS = ['classic' => 'Classic grid', 'editorial' => 'Editorial list', 'night' => 'Dark split', 'kinetic' => 'Kinetic · Motion portfolio'];

    public const PALETTES = ['iris' => 'Iris', 'pine' => 'Pine', 'clay' => 'Terracotta', 'sea' => 'Ocean', 'ember' => 'Ember'];

    protected $fillable = ['name', 'category', 'palette', 'layout', 'price_minor', 'available'];

    public function layoutLabel(): string
    {
        return $this->package_id ? 'Imported HTML/CSS' : self::LAYOUTS[$this->layout];
    }

    public function price(): string
    {
        return $this->price_minor ? Region::money($this->price_minor) : __('Free');
    }

    public function orders()
    {
        return $this->hasMany(TemplateOrder::class);
    }

    public function scopeForCustomer($query, User $user)
    {
        return $query->where('category', $user->category)->where(fn ($q) => $q
            ->where('available', true)->orWhereHas('orders', fn ($orders) => $orders
            ->where('user_id', $user->id)->where('status', 'approved')));
    }
}
