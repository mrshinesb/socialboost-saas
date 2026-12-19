<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promo_redemptions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('promo_code_id')->constrained()->restrictOnDelete();
    $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
    $table->unsignedInteger('discount_amount_minor')->default(0);
    $table->timestamp('redeemed_at');
    $table->timestamps();
    $table->index(['promo_code_id', 'user_id']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_redemptions');
    }
};
