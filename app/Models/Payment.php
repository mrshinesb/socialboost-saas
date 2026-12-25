<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['workspace_id','subscription_id','template_order_id','provider','provider_payment_id','amount_minor','currency','status','description','paid_at','provider_metadata'];
    protected function casts(): array { return ['paid_at'=>'datetime','provider_metadata'=>'array']; }
    public function workspace() { return $this->belongsTo(Workspace::class); }
    public function subscription() { return $this->belongsTo(Subscription::class); }
    public function templateOrder() { return $this->belongsTo(TemplateOrder::class); }
}
