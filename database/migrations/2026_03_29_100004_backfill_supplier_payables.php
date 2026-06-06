<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $grns = DB::table('grns')->get();

        foreach ($grns as $grn) {
            $total = DB::table('grn_items')
                ->where('grn_id', $grn->id)
                ->sum(DB::raw('cost_price * quantity'));

            // idempotent: skip if already backfilled
            $exists = DB::table('supplier_payables')
                ->where('grn_id', $grn->id)
                ->exists();

            if (! $exists && $total > 0) {
                DB::table('supplier_payables')->insert([
                    'supplier_id' => $grn->supplier_id,
                    'grn_id'      => $grn->id,
                    'amount'      => $total,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Not reversible without risk of removing genuine data
    }
};
