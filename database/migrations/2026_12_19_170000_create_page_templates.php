<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_templates', function (Blueprint $table) {
            $table->id();
            $table->string('category', 24);
            $table->string('name');
            $table->unique(['category', 'name']);
            $table->string('layout', 24);
            $table->string('palette', 24);
            $table->unsignedInteger('price_minor')->default(0);
            $table->boolean('available')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
        Schema::table('customer_pages', function (Blueprint $table) {
            $table->foreignId('page_template_id')->nullable()->constrained()->restrictOnDelete();
        });
        Schema::create('template_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('page_template_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('price_minor');
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'page_template_id', 'status']);
        });
        foreach ([
            ['personal', 'Studio', 'classic', 'iris', 0],
            ['personal', 'Folio', 'editorial', 'clay', 900],
            ['personal', 'After Dark', 'night', 'iris', 1500],
            ['cafe', 'Garden', 'classic', 'pine', 0],
            ['cafe', 'Bistro', 'editorial', 'clay', 900],
            ['cafe', 'Midnight Roast', 'night', 'pine', 1500],
        ] as [$category,$name,$layout,$palette,$price]) {
            DB::table('page_templates')->insert(compact('category', 'name', 'layout', 'palette') + [
                'price_minor' => $price, 'is_default' => $price === 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('template_orders');
        Schema::table('customer_pages', fn (Blueprint $table) => $table->dropConstrainedForeignId('page_template_id'));
        Schema::dropIfExists('page_templates');
    }
};
