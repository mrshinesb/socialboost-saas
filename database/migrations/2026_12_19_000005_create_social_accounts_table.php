<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
    $table->foreignId('social_platform_id')->constrained()->restrictOnDelete();
    $table->string('external_account_id');
    $table->string('account_name');
    $table->string('account_handle')->nullable();
    $table->string('status', 30)->default('connected')->index();
    $table->timestamp('connected_at')->nullable();
    $table->timestamps();
    $table->unique(['social_platform_id', 'external_account_id']);
    $table->index(['workspace_id', 'status']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
