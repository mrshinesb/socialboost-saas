<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('workspace_id')->nullable()->constrained()->nullOnDelete();
    $table->string('action', 120);
    $table->string('subject_type')->nullable();
    $table->unsignedBigInteger('subject_id')->nullable();
    $table->json('metadata')->nullable();
    $table->ipAddress('ip_address')->nullable();
    $table->timestamps();
    $table->index(['subject_type', 'subject_id']);
    $table->index(['workspace_id', 'created_at']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
