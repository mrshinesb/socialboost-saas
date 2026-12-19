<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SocialPlatform extends Model
{
    protected $fillable = ['name','slug','is_active','capabilities'];
    protected function casts(): array { return ['is_active'=>'boolean','capabilities'=>'array']; }
    public function accounts() { return $this->hasMany(SocialAccount::class); }
}
