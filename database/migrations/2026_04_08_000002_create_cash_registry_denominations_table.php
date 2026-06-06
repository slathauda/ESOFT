<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_registry_denominations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_registry_id')->constrained('cash_registries')->cascadeOnDelete();
            $table->decimal('denomination', 10, 2);
            $table->enum('denomination_type', ['note', 'coin']);
            $table->integer('count')->default(0);
            $table->decimal('amount', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_registry_denominations');
    }
};
