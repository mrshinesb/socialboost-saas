<?php

namespace App\Models;

use App\Services\Region;
use Illuminate\Database\Eloquent\Model;

class PageItem extends Model
{
    protected $fillable = ['title', 'description', 'url', 'price', 'currency', 'image'];

    public function formattedPrice(): string
    {
        return Region::money((int) round($this->price * 100), $this->currency ?? 'EUR');
    }

    public function page()
    {
        return $this->belongsTo(CustomerPage::class, 'customer_page_id');
    }
}
