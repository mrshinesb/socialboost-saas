<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
    $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
    $table->string('provider', 30)->nullable();
    $table->string('provider_subscription_id')->nullable()->unique();
    $table->string('status', 30)->default('trialing')->index();
    $table->timestamp('trial_ends_at')->nullable();
    $table->timestamp('starts_at')->nullable();
    $table->timestamp('ends_at')->nullable();
    $table->timestamp('cancelled_at')->nullable();
    $table->timestamps();
    $table->index(['workspace_id', 'status']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
