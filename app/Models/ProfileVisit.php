<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ProfileVisit extends Model
{
    use MassPrunable;

    public const RETENTION_DAYS = 30;

    public $timestamps = false;

    protected $fillable = ['customer_page_id', 'viewer_id', 'viewed_at'];

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime'];
    }

    public static function cutoff(): Carbon
    {
        return now()->subDays(self::RETENTION_DAYS);
    }

    public function prunable(): Builder
    {
        return static::where('viewed_at', '<', static::cutoff());
    }

    public function viewer()
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }
}
