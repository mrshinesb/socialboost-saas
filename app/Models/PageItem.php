<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageItem extends Model
{
    protected $fillable = ['title', 'description', 'url', 'price', 'image'];

    public function page()
    {
        return $this->belongsTo(CustomerPage::class, 'customer_page_id');
    }
}
