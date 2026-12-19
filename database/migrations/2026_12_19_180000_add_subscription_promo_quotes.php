<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('promo_code_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('original_price_minor')->nullable();
            $table->unsignedBigInteger('discount_minor')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_code_id');
            $table->dropColumn(['original_price_minor', 'discount_minor']);
        });
    }
};
