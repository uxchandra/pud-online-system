<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepartmentBudget extends Model
{
    protected $table = 'department_budgets';

    protected $fillable = [
        'department_id',
        'saldo_awal',
        'saldo_sisa',
        'periode',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Total pengeluaran department pada periode (tahun) budget ini.
     * Semua order kecuali Rejected, karena saldo sudah dipotong sejak order dibuat.
     */
    public function totalPengeluaran(): float
    {
        return (float) Order::where('department_id', $this->department_id)
            ->whereYear('created_at', $this->periode)
            ->where('status', '!=', 'Rejected')
            ->sum('total_cost');
    }

    /**
     * Hitung ulang saldo sisa = saldo awal - total pengeluaran (minimal 0).
     */
    public function recalculate(): array
    {
        $totalSpent   = $this->totalPengeluaran();
        $oldSaldoSisa = (float) $this->saldo_sisa;
        $newSaldoSisa = max(0, $this->saldo_awal - $totalSpent);

        $this->update(['saldo_sisa' => $newSaldoSisa]);

        return [
            'department'     => $this->department->kode ?? '-',
            'saldo_awal'     => (float) $this->saldo_awal,
            'total_spent'    => $totalSpent,
            'old_saldo_sisa' => $oldSaldoSisa,
            'new_saldo_sisa' => $newSaldoSisa,
            'difference'     => $newSaldoSisa - $oldSaldoSisa,
        ];
    }

    public function persentaseSisa(): float
    {
        return $this->saldo_awal > 0 ? ($this->saldo_sisa / $this->saldo_awal) * 100 : 0;
    }
}
