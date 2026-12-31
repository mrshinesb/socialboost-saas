<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve existing profiles while making the fields required for the
        // visiting-card layout (name, role, skills/about, and location).
        DB::table('customer_pages')->whereNull('headline')->update(['headline' => 'Professional']);
        DB::table('customer_pages')->whereNull('bio')->update(['bio' => 'About me']);
        DB::table('customer_pages')->whereNull('location')->update(['location' => 'Location']);

        Schema::table('customer_pages', function (Blueprint $table) {
            $table->string('headline', 120)->nullable(false)->change();
            $table->text('bio')->nullable(false)->change();
            $table->string('location', 150)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('customer_pages', function (Blueprint $table) {
            $table->string('headline', 120)->nullable()->change();
            $table->text('bio')->nullable()->change();
            $table->string('location', 150)->nullable()->change();
        });
    }
};
