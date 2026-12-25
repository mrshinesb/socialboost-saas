<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateOrder extends Model
{
    protected $fillable = ['user_id', 'page_template_id', 'price_minor', 'status', 'reviewed_by', 'provider', 'provider_order_id'];

    public function template()
    {
        return $this->belongsTo(PageTemplate::class, 'page_template_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
