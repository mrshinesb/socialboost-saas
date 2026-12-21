<?php

namespace App\Models;

use App\Services\Region;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PageTemplate extends Model
{
    use SoftDeletes;

    public const LAYOUTS = ['classic' => 'Classic grid', 'editorial' => 'Editorial list', 'night' => 'Dark split', 'kinetic' => 'Kinetic · Motion portfolio', 'paper' => 'Paper · Presentation portfolio'];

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

    public function pages()
    {
        return $this->hasMany(CustomerPage::class);
    }

    public function customerDesigns()
    {
        return $this->hasMany(PortfolioDesign::class)->whereNotNull('customer_page_id');
    }

    public function deletionBlocker(): ?string
    {
        return match (true) {
            (bool) $this->is_default => 'Default templates cannot be deleted.',
            $this->pages_exists => 'This template is assigned to a customer page.',
            $this->orders_exists => 'This template has order history.',
            $this->customer_designs_exists => 'Customers have saved customizations for this template.',
            default => null,
        };
    }

    public function scopeForCustomer($query, User $user)
    {
        return $query->where(fn ($q) => $q
            ->where('available', true)->orWhereHas('orders', fn ($orders) => $orders
            ->where('user_id', $user->id)->where('status', 'approved')));
    }
}
