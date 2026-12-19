<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('post_publications', function (Blueprint $table) {
    $table->id();
    $table->foreignId('post_target_id')->constrained()->cascadeOnDelete();
    $table->string('external_post_id')->nullable();
    $table->string('status', 30)->default('queued')->index();
    $table->timestamp('published_at')->nullable();
    $table->text('error_message')->nullable();
    $table->unsignedInteger('attempts')->default(0);
    $table->timestamps();
});
    }

    public function down(): void
    {
        Schema::dropIfExists('post_publications');
    }
};
