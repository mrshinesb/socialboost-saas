<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_pages', function (Blueprint $table) {
            $table->string('visiting_card_template', 24)->default('studio');
            $table->string('wiki_template', 24)->default('notebook');
        });
    }

    public function down(): void
    {
        Schema::table('customer_pages', fn (Blueprint $table) => $table->dropColumn(['visiting_card_template', 'wiki_template']));
    }
};
