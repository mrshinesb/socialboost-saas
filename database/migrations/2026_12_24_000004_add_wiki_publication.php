<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_pages', function (Blueprint $table) {
            $table->boolean('wiki_published')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('customer_pages', fn (Blueprint $table) => $table->dropColumn('wiki_published'));
    }
};
