<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_templates', fn (Blueprint $table) => $table->softDeletes());

        DB::transaction(function () {
            $defaults = [
                'personal' => ['Paper Portfolio', 'paper', 'clay'],
                'cafe' => ['Café Sol', 'classic', 'pine'],
            ];
            $keep = [];
            foreach ($defaults as $category => [$name, $layout, $palette]) {
                $templates = DB::table('page_templates')->where('category', $category);
                $id = (clone $templates)->where('name', $name)->value('id');
                if (! $id) {
                    $id = $category === 'cafe'
                        ? $templates->where('is_default', true)->value('id')
                        : $templates->where('layout', 'paper')->oldest('id')->value('id');
                }
                $values = [
                    'name' => $name, 'category' => $category, 'price_minor' => 0,
                    'available' => true, 'is_default' => true, 'updated_at' => now(),
                ];
                if ($id) {
                    if ($category === 'personal') {
                        $values['layout'] = 'paper';
                    }
                    DB::table('page_templates')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('page_templates')->insertGetId($values + compact('layout', 'palette') + ['created_at' => now()]);
                }
                $keep[] = $id;
                DB::table('customer_pages')->where('category', $category)->update(['page_template_id' => $id]);
            }

            // All remaining designs are free or retired. No unlock requests are needed.
            DB::table('template_orders')->where('status', 'pending')->update(['status' => 'withdrawn', 'updated_at' => now()]);
            $retired = DB::table('page_templates')->whereNotIn('id', $keep);
            (clone $retired)->whereNotIn('id', DB::table('template_orders')->select('page_template_id'))
                ->whereNotIn('id', DB::table('portfolio_designs')->select('page_template_id'))->delete();
            $retired->update(['available' => false, 'is_default' => false, 'deleted_at' => now()]);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restore the pre-migration backup to recover deleted templates and page assignments.');
    }
};
