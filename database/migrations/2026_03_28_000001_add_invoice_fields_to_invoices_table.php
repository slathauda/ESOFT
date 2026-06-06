<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('customer_contact')->nullable()->after('customer_name');
            $table->text('customer_address')->nullable()->after('customer_contact');
            $table->text('customer_note')->nullable()->after('customer_address');
            $table->enum('discount_type', ['none', 'item', 'overall', 'both'])->default('none')->after('customer_note');
            $table->decimal('discount_percentage', 5, 2)->nullable()->after('discount_type');
            $table->decimal('discount_amount', 10, 2)->nullable()->after('discount_percentage');
            $table->decimal('subtotal', 10, 2)->default(0)->after('discount_amount');
            $table->decimal('total_discount', 10, 2)->default(0)->after('subtotal');
            $table->decimal('total_amount', 10, 2)->default(0)->after('total_discount');
            $table->enum('status', ['draft', 'paid', 'cancelled'])->default('draft')->after('total_amount');
            $table->enum('payment_method', ['cash', 'card', 'bank_transfer'])->nullable()->after('status');
            $table->timestamp('paid_at')->nullable()->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'customer_contact',
                'customer_address',
                'customer_note',
                'discount_type',
                'discount_percentage',
                'discount_amount',
                'subtotal',
                'total_discount',
                'total_amount',
                'status',
                'payment_method',
                'paid_at',
            ]);
        });
    }
};
