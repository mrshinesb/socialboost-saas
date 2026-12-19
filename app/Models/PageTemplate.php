<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageTemplate extends Model
{
    public const LAYOUTS = ['classic' => 'Classic grid', 'editorial' => 'Editorial list', 'night' => 'Dark split'];

    public const PALETTES = ['iris' => 'Iris', 'pine' => 'Pine', 'clay' => 'Terracotta', 'sea' => 'Ocean'];

    protected $fillable = ['name', 'category', 'palette', 'layout', 'price_minor', 'available'];

    public function price(): string
    {
        return $this->price_minor ? '€'.number_format($this->price_minor / 100, 2) : 'Free';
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
