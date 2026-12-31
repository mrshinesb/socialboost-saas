<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_pages', function (Blueprint $table) {
            $table->string('address', 255)->nullable()->after('location');
            $table->string('phone', 40)->nullable()->after('address');
            $table->string('brand_line', 255)->nullable()->after('phone');
            $table->string('tagline', 255)->nullable()->after('brand_line');
        });
    }

    public function down(): void
    {
        Schema::table('customer_pages', function (Blueprint $table) {
            $table->dropColumn(['address', 'phone', 'brand_line', 'tagline']);
        });
    }
};
