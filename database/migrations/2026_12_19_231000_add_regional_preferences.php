<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regional_settings', function (Blueprint $table) {
            $table->id();
            $table->string('language', 5)->default('en');
            $table->char('currency', 3)->default('EUR');
        });
        DB::table('regional_settings')->insert(['id' => 1]);

        Schema::table('page_items', function (Blueprint $table) {
            $table->char('currency', 3)->default('EUR');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('language', 5)->nullable();
            $table->char('shop_currency', 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('page_items', fn (Blueprint $table) => $table->dropColumn('currency'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['language', 'shop_currency']));
        Schema::dropIfExists('regional_settings');
    }
};
