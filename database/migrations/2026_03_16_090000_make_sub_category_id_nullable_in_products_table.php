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
            // Recreate FK to allow null + set null on delete
            $table->dropForeign(['sub_category_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('sub_category_id')->nullable()->change();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('sub_category_id')
                ->references('id')
                ->on('sub_categories')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Best-effort: ensure no NULLs before making NOT NULL again.
        $uncategorizedCategoryId = DB::table('categories')->where('name', 'Uncategorized')->value('id');
        if (!$uncategorizedCategoryId) {
            $uncategorizedCategoryId = DB::table('categories')->insertGetId([
                'name' => 'Uncategorized',
                'description' => 'System category for uncategorized products.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $generalSubCategoryId = DB::table('sub_categories')
            ->where('category_id', $uncategorizedCategoryId)
            ->where('name', 'General')
            ->value('id');

        if (!$generalSubCategoryId) {
            $generalSubCategoryId = DB::table('sub_categories')->insertGetId([
                'category_id' => $uncategorizedCategoryId,
                'name' => 'General',
                'description' => 'Default subcategory.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('products')
            ->whereNull('sub_category_id')
            ->update(['sub_category_id' => $generalSubCategoryId]);

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['sub_category_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('sub_category_id')->nullable(false)->change();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreign('sub_category_id')
                ->references('id')
                ->on('sub_categories')
                ->restrictOnDelete();
        });
    }
};

