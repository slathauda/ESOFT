<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('customer_type_id')
                ->nullable()
                ->constrained('customer_types')
                ->nullOnDelete();
            $table->text('address')->nullable();
            $table->decimal('default_overall_discount', 5, 2)->default(0);
            $table->decimal('default_item_discount', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
