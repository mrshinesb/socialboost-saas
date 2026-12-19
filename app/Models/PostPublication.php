<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostPublication extends Model
{
    protected $fillable = ['post_target_id','external_post_id','status','published_at','error_message','attempts'];
    protected function casts(): array { return ['published_at'=>'datetime']; }
    public function target() { return $this->belongsTo(PostTarget::class, 'post_target_id'); }
}
