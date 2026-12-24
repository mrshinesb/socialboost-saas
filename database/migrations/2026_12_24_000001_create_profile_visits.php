<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('share_profile_visits')->default(false);
        });

        Schema::create('profile_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('viewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('viewer_id');
            $table->timestamp('viewed_at')->index();
            $table->index(['customer_page_id', 'viewed_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_visits');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('share_profile_visits'));
    }
};
