<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
    $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
    $table->string('title')->nullable();
    $table->longText('caption')->nullable();
    $table->string('status', 30)->default('draft')->index();
    $table->timestamps();
    $table->softDeletes();
    $table->index(['workspace_id', 'created_at']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
