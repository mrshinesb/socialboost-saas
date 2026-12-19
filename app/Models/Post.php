<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['workspace_id','created_by','title','caption','status'];
    public function workspace() { return $this->belongsTo(Workspace::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function media() { return $this->hasMany(PostMedia::class); }
    public function targets() { return $this->hasMany(PostTarget::class); }
    public function schedule() { return $this->hasOne(ScheduledPost::class); }
}
