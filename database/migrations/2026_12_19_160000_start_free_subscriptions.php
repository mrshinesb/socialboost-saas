<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $free = DB::table('subscription_plans')->where('slug', 'free')->where('price_minor', 0)->value('id');
        if (! $free) {
            return;
        }

        DB::table('workspaces')->whereNull('deleted_at')->whereNotExists(fn ($q) => $q->from('subscriptions')
            ->whereColumn('subscriptions.workspace_id', 'workspaces.id'))->orderBy('id')->eachById(function ($workspace) use ($free) {
                DB::table('subscriptions')->insert([
                    'workspace_id' => $workspace->id, 'subscription_plan_id' => $free,
                    'status' => 'active', 'starts_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        // Preserve subscription history on rollback.
    }
};
