<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method'); // cash, card, bank_transfer, cheque
            $table->date('payment_date');
            // Cheque-specific (nullable for other methods)
            $table->foreignId('bank_id')->nullable()->constrained('banks')->nullOnDelete();
            $table->string('cheque_number')->nullable();
            $table->date('cheque_issued_date')->nullable();
            $table->date('cheque_date')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
    }
};
