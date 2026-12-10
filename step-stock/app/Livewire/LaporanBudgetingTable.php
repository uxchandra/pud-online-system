<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\DepartmentBudget;
use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanBudgetingTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Pilihan di dropdown; baru berlaku setelah tombol Filter ditekan
    public $periodeInput = '';
    public $periode = '';
    public $search = '';
    public $perPage = 25;

    public function mount()
    {
        $this->resetFilter();
    }

    /**
     * Kembali ke tahun berjalan (langsung ditampilkan kalau ada datanya).
     */
    public function resetFilter()
    {
        $this->reset('periodeInput', 'periode', 'search');
        if ($this->periodes()->contains(date('Y'))) {
            $this->periodeInput = $this->periode = date('Y');
        }
        $this->resetPage();
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function terapkanFilter()
    {
        if (!$this->periodeInput) {
            $this->dispatch('budgeting-notify', icon: 'warning', message: 'Pilih periode terlebih dahulu!');
            return;
        }

        $this->periode = $this->periodeInput;
        $this->resetPage();
    }

    /**
     * Periode dari budget dan dari tahun order, supaya tahun tanpa budget tetap muncul.
     */
    private function periodes()
    {
        $dariBudget = DepartmentBudget::distinct()->pluck('periode')->map(fn ($y) => (string) $y);
        $dariOrder = Order::selectRaw('YEAR(COALESCE(tanggal_order, created_at)) as periode')->distinct()->pluck('periode')->map(fn ($y) => (string) $y);

        return $dariBudget->merge($dariOrder)->filter()->unique()->sortDesc()->values();
    }

    /**
     * Ringkasan per department: anggaran, pengeluaran, sisa, & % penyerapan.
     * Pengeluaran sama dengan DepartmentBudget::totalPengeluaran (semua order kecuali Rejected).
     */
    private function ringkasan(string $periode)
    {
        $pengeluaran = Order::where('status', '!=', 'Rejected')
            ->whereYear('created_at', $periode)
            ->groupBy('department_id')
            ->select('department_id', DB::raw('SUM(CAST(total_cost AS DECIMAL(15,2))) as total'))
            ->pluck('total', 'department_id');

        $anggaran = DepartmentBudget::where('periode', $periode)->pluck('saldo_awal', 'department_id');

        return Department::whereIn('id', $pengeluaran->keys())->orderBy('kode')->get()
            ->map(function ($dept) use ($pengeluaran, $anggaran) {
                $spent = (float) $pengeluaran[$dept->id];
                $awal = (float) ($anggaran[$dept->id] ?? 0);
                // Tanpa anggaran: hanya pengeluaran yang ditampilkan
                $persen = $awal > 0 ? round($spent / $awal * 100, 1) : null;

                return (object) [
                    'department_id' => $dept->id,
                    'kode'          => $dept->kode,
                    'nama'          => $dept->nama_departemen,
                    'saldo_awal'    => $awal,
                    'total_spent'   => $spent,
                    'saldo_sisa'    => $awal > 0 ? max(0, $awal - $spent) : 0,
                    'persen'        => $persen,
                    'warna'         => $persen === null ? 'bg-secondary' : ($persen >= 75 ? 'bg-danger' : ($persen >= 50 ? 'bg-warning' : 'bg-success')),
                ];
            })
            ->sortByDesc('total_spent')
            ->values();
    }

    public function render()
    {
        $rows = $this->periode ? $this->ringkasan($this->periode) : collect();

        if (trim($this->search) !== '') {
            $search = strtolower(trim($this->search));
            $rows = $rows->filter(fn ($r) => str_contains(strtolower($r->kode . ' ' . $r->nama), $search))->values();
        }

        // -1 = tampilkan semua
        $perPage = (int) $this->perPage === -1 ? max($rows->count(), 1) : (int) $this->perPage;
        $page = $this->getPage();
        $paginator = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page);

        return view('livewire.laporan-budgeting-table', [
            'rows'     => $paginator,
            'periodes' => $this->periodes(),
        ]);
    }
}
