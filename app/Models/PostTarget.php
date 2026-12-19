<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTarget extends Model
{
    protected $fillable = ['post_id','social_account_id','status'];
    public function post() { return $this->belongsTo(Post::class); }
    public function socialAccount() { return $this->belongsTo(SocialAccount::class); }
    public function publications() { return $this->hasMany(PostPublication::class); }
    public function analytics() { return $this->hasMany(PostAnalytic::class); }
}
