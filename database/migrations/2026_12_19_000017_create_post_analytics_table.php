<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('post_analytics', function (Blueprint $table) {
    $table->id();
    $table->foreignId('post_target_id')->constrained()->cascadeOnDelete();
    $table->string('metric', 60);
    $table->unsignedBigInteger('metric_value')->default(0);
    $table->timestamp('recorded_at')->index();
    $table->timestamps();
    $table->index(['post_target_id', 'metric', 'recorded_at']);
});
    }

    public function down(): void
    {
        Schema::dropIfExists('post_analytics');
    }
};
