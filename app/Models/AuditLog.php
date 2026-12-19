<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = ['user_id','workspace_id','action','subject_type','subject_id','metadata','ip_address'];
    protected function casts(): array { return ['metadata'=>'array']; }
    public function user() { return $this->belongsTo(User::class); }
    public function workspace() { return $this->belongsTo(Workspace::class); }
}
