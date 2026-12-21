<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_pages', function (Blueprint $table) {
            $table->string('public_language', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customer_pages', fn (Blueprint $table) => $table->dropColumn('public_language'));
    }
};
