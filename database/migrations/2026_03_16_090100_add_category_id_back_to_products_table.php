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
            if (!Schema::hasColumn('products', 'category_id')) {
                $table->foreignId('category_id')->nullable()->after('name');
            }
        });

        // Backfill category_id from sub_category_id where possible.
        // Use a correlated subquery so this works across DB drivers (SQLite/MySQL/Postgres).
        DB::statement("
            UPDATE products
            SET category_id = (
                SELECT category_id
                FROM sub_categories
                WHERE sub_categories.id = products.sub_category_id
            )
            WHERE category_id IS NULL
              AND sub_category_id IS NOT NULL
        ");

        // Any remaining NULL (because sub_category_id is NULL) goes to Uncategorized.
        $uncategorizedCategoryId = DB::table('categories')->where('name', 'Uncategorized')->value('id');
        if (!$uncategorizedCategoryId) {
            $uncategorizedCategoryId = DB::table('categories')->insertGetId([
                'name' => 'Uncategorized',
                'description' => 'System category for uncategorized products.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('products')
            ->whereNull('category_id')
            ->update(['category_id' => $uncategorizedCategoryId]);

        Schema::table('products', function (Blueprint $table) {
            // Enforce required
            $table->foreignId('category_id')->nullable(false)->change();
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'category_id')) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            }
        });
    }
};

