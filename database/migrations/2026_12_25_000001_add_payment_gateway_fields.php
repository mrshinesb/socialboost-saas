<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('template_orders', function (Blueprint $table) {
            $table->string('provider', 30)->nullable();
            $table->string('provider_order_id')->nullable()->unique();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('template_order_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('template_order_id');
        });
        Schema::table('template_orders', function (Blueprint $table) {
            $table->dropColumn(['provider', 'provider_order_id']);
        });
    }
};
