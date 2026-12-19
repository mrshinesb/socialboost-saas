<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('category', 24)->default('personal');
        });
        Schema::create('customer_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 24);
            $table->unique(['user_id', 'category']);
            $table->uuid('public_id')->unique();
            $table->string('display_name');
            $table->string('headline')->nullable();
            $table->text('bio')->nullable();
            $table->string('location')->nullable();
            $table->string('website', 500)->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('page_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_page_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('url', 500)->nullable();
            $table->decimal('price', 8, 2)->nullable();
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_items');
        Schema::dropIfExists('customer_pages');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('category'));
    }
};
