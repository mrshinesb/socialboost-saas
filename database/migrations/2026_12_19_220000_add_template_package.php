<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_templates', fn (Blueprint $table) => $table->uuid('package_id')->nullable()->unique());
    }

    public function down(): void
    {
        Schema::table('page_templates', fn (Blueprint $table) => $table->dropColumn('package_id'));
    }
};
