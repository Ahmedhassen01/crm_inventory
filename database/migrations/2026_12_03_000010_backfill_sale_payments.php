<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('sales')
            ->where('amount_paid', '>', 0)
            ->orderBy('id')
            ->chunkById(200, function ($sales) {
                foreach ($sales as $sale) {
                    $hasPayment = DB::table('sale_payments')
                        ->where('sale_id', $sale->id)
                        ->exists();

                    if ($hasPayment) {
                        continue;
                    }

                    DB::table('sale_payments')->insert([
                        'sale_id' => $sale->id,
                        'amount' => $sale->amount_paid,
                        'method' => $sale->payment_method ?? 'cash',
                        'reference' => $sale->payment_reference ?? null,
                        'received_by' => $sale->user_id ?? null,
                        'paid_at' => $sale->created_at ?? now(),
                        'notes' => 'Backfilled from the original sale record.',
                        'created_at' => $sale->created_at ?? now(),
                        'updated_at' => $sale->updated_at ?? now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Backfilled rows are indistinguishable from real ledger entries, so this is intentionally irreversible.
    }
};
