<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pbIds = DB::table('pb_in')->where('status', 'approved')->pluck('id');

        foreach ($pbIds as $pbId) {
            $details = DB::table('pb_detail')
                ->where('pb_in_id', $pbId)
                ->where('status', 'approved')
                ->get(['jumlah', 'qty_diterima']);

            if ($details->isEmpty()) {
                continue;
            }

            $adaYangDiterima = $details->contains(fn ($d) => $d->qty_diterima > 0);
            $semuaTerpenuhi = $details->every(fn ($d) => $d->qty_diterima >= $d->jumlah);

            $status = !$adaYangDiterima ? 'open' : ($semuaTerpenuhi ? 'closed' : 'partial');

            DB::table('pb_in')->where('id', $pbId)->update(['status_control' => $status]);
        }
    }

    public function down(): void
    {
        // Data fix, tidak bisa di-rollback.
    }
};
