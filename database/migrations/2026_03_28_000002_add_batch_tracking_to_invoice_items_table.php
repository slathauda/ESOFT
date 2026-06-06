<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('grn_item_id')->nullable()->after('product_id')->constrained('grn_items')->nullOnDelete();
            $table->decimal('cost_price', 8, 2)->default(0)->after('grn_item_id');
            $table->decimal('item_discount_percentage', 5, 2)->nullable()->after('selling_price');
            $table->decimal('item_discount_amount', 10, 2)->nullable()->after('item_discount_percentage');
            $table->decimal('subtotal', 10, 2)->default(0)->after('item_discount_amount');
            $table->decimal('discount', 10, 2)->default(0)->after('subtotal');
            $table->decimal('total', 10, 2)->default(0)->after('discount');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropForeign(['grn_item_id']);
            $table->dropColumn([
                'grn_item_id',
                'cost_price',
                'item_discount_percentage',
                'item_discount_amount',
                'subtotal',
                'discount',
                'total',
            ]);
        });
    }
};
