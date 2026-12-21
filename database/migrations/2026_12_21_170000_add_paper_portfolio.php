<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_page_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('settings');
            $table->timestamps();
            $table->unique(['page_template_id', 'customer_page_id']);
        });
        DB::table('page_templates')->insert([
            'name' => 'Paper Portfolio', 'category' => 'personal', 'layout' => 'paper',
            'palette' => 'clay', 'price_minor' => 1200, 'available' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('page_templates')->where('layout', 'paper')->update(['layout' => 'classic', 'available' => false]);
        Schema::dropIfExists('portfolio_designs');
    }
};
