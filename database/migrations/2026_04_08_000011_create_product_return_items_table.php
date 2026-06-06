<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_return_id')->constrained()->cascadeOnDelete();
            $table->foreignId('original_invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('original_invoice_item_id')->constrained('invoice_items')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grn_item_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('quantity');
            $table->decimal('selling_price', 10, 2);
            $table->decimal('cost_price', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->enum('condition', ['good', 'damaged'])->default('good');
            $table->text('remark')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_return_items');
    }
};
