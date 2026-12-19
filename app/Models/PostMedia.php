<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostMedia extends Model
{
    protected $fillable = ['post_id','disk','file_path','media_type','size_bytes','sort_order'];
    public function post() { return $this->belongsTo(Post::class); }
}
