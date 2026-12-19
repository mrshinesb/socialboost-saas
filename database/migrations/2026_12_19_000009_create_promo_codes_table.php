<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
    $table->id();
    $table->string('code')->unique();
    $table->string('discount_type', 20); // percentage or fixed
    $table->unsignedInteger('discount_value');
    $table->char('currency', 3)->default('EUR');
    $table->unsignedInteger('max_redemptions')->nullable();
    $table->unsignedInteger('per_user_limit')->default(1);
    $table->unsignedInteger('redeemed_count')->default(0);
    $table->timestamp('starts_at')->nullable();
    $table->timestamp('expires_at')->nullable();
    $table->boolean('is_active')->default(true);
    $table->json('plan_slugs')->nullable();
    $table->timestamps();
});
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
