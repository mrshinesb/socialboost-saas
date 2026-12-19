<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
    $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
    $table->string('provider', 30);
    $table->string('provider_payment_id')->nullable()->unique();
    $table->unsignedBigInteger('amount_minor');
    $table->char('currency', 3)->default('EUR');
    $table->string('status', 30)->default('pending')->index();
    $table->string('description')->nullable();
    $table->timestamp('paid_at')->nullable();
    $table->json('provider_metadata')->nullable();
    $table->timestamps();
    $table->index(['workspace_id', 'created_at']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
