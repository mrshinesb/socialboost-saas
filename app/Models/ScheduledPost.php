<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduledPost extends Model
{
    protected $fillable = ['post_id','scheduled_at','timezone','status'];
    protected function casts(): array { return ['scheduled_at'=>'datetime']; }
    public function post() { return $this->belongsTo(Post::class); }
}
