<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_pages', fn (Blueprint $table) => $table->string('profile_video')->nullable());
        DB::table('page_templates')->insert([
            'name' => 'Kinetic', 'category' => 'personal', 'layout' => 'kinetic', 'palette' => 'ember',
            'price_minor' => 3000, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('page_templates')->where('layout', 'kinetic')->update(['layout' => 'classic', 'palette' => 'iris', 'available' => false]);
        Schema::table('customer_pages', fn (Blueprint $table) => $table->dropColumn('profile_video'));
    }
};
