<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostAnalytic extends Model
{
    protected $fillable = ['post_target_id','metric','metric_value','recorded_at'];
    protected function casts(): array { return ['recorded_at'=>'datetime']; }
    public function target() { return $this->belongsTo(PostTarget::class, 'post_target_id'); }
}
