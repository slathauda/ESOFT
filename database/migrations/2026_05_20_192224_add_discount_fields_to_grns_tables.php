<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('grns', function (Blueprint $table) {
            $table->enum('discount_type', ['none', 'item', 'overall', 'both'])->default('none')->after('grn_date');
            $table->decimal('discount_percentage', 5, 2)->nullable()->after('discount_type');
            $table->decimal('discount_amount', 10, 2)->nullable()->after('discount_percentage');
            $table->decimal('subtotal', 10, 2)->default(0)->after('discount_amount');
            $table->decimal('total_discount', 10, 2)->default(0)->after('subtotal');
            $table->decimal('total_amount', 10, 2)->default(0)->after('total_discount');
        });

        Schema::table('grn_items', function (Blueprint $table) {
            $table->decimal('item_discount_percentage', 5, 2)->nullable()->after('quantity');
            $table->decimal('item_discount_amount', 10, 2)->nullable()->after('item_discount_percentage');
            $table->decimal('subtotal', 10, 2)->default(0)->after('item_discount_amount');
            $table->decimal('discount', 10, 2)->default(0)->after('subtotal');
            $table->decimal('total', 10, 2)->default(0)->after('discount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grns_tables', function (Blueprint $table) {
            //
        });
    }
};
