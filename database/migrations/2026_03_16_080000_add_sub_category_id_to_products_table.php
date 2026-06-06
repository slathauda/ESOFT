<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('sub_category_id')
                ->nullable()
                ->after('category_id')
                ->constrained('sub_categories')
                ->restrictOnDelete();
        });

        // Backfill existing rows to keep data consistent.
        // Strategy:
        // - Ensure an "Uncategorized" category exists.
        // - Ensure a "General" subcategory exists per category.
        // - Move product association to sub_category_id via the category's "General" subcategory.
        $uncategorizedCategoryId = DB::table('categories')->where('name', 'Uncategorized')->value('id');
        if (!$uncategorizedCategoryId) {
            $uncategorizedCategoryId = DB::table('categories')->insertGetId([
                'name' => 'Uncategorized',
                'description' => 'System category for uncategorized products.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Any product without a category_id gets assigned to Uncategorized (temporary, to enable 3NF).
        DB::table('products')
            ->whereNull('category_id')
            ->update(['category_id' => $uncategorizedCategoryId]);

        // Ensure "General" subcategory exists for each category and cache ids.
        $generalSubCategoryByCategoryId = [];
        $categoryIds = DB::table('categories')->pluck('id');
        foreach ($categoryIds as $categoryId) {
            $subCategoryId = DB::table('sub_categories')
                ->where('category_id', $categoryId)
                ->where('name', 'General')
                ->value('id');

            if (!$subCategoryId) {
                $subCategoryId = DB::table('sub_categories')->insertGetId([
                    'category_id' => $categoryId,
                    'name' => 'General',
                    'description' => 'Default subcategory.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $generalSubCategoryByCategoryId[(int) $categoryId] = (int) $subCategoryId;
        }

        // Assign sub_category_id based on category_id via the category's "General" subcategory.
        foreach ($generalSubCategoryByCategoryId as $categoryId => $subCategoryId) {
            DB::table('products')
                ->where('category_id', $categoryId)
                ->whereNull('sub_category_id')
                ->update(['sub_category_id' => $subCategoryId]);
        }

        // Enforce not-null going forward.
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('sub_category_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['sub_category_id']);
            $table->dropColumn('sub_category_id');
        });
    }
};

