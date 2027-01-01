<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialAccount extends Model
{
    protected $fillable = ['workspace_id','social_platform_id','external_account_id','account_name','account_handle','profile_url','status','connected_at'];
    protected function casts(): array { return ['connected_at'=>'datetime']; }
    public function workspace() { return $this->belongsTo(Workspace::class); }
    public function platform() { return $this->belongsTo(SocialPlatform::class, 'social_platform_id'); }
    public function token() { return $this->hasOne(SocialToken::class); }
}
