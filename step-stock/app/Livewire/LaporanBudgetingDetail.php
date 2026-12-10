<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\DepartmentBudget;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanBudgetingDetail extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Dari tautan halaman ringkasan: /laporan-budgeting/detail?department_id=..&periode=..
    #[Url(as: 'department_id')]
    public $departmentId = '';
    #[Url]
    public $periode = '';

    // Pilihan di form, baru berlaku setelah tombol Tampilkan ditekan
    public $departmentInput = '';
    public $periodeInput = '';

    public $search = '';
    public $perPage = 10;
    public $sortField = 'tanggal';
    public $sortDir = 'desc';

    private const SORTABLE = [
        'tanggal' => 'o.created_at',
        'nama'    => 'b.nama_barang',
        'qty'     => 'oi.quantity',
        'harga'   => 'harga',
        'total'   => 'total_harga',
    ];

    public function mount()
    {
        $this->departmentInput = $this->departmentId;
        $this->periodeInput = $this->periode;
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function tampilkan()
    {
        if (!$this->departmentInput || !$this->periodeInput) {
            $this->dispatch('budgeting-notify', icon: 'warning', title: 'Peringatan', message: 'Departemen dan Periode harus dipilih!');
            return;
        }

        $this->departmentId = $this->departmentInput;
        $this->periode = $this->periodeInput;
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if (!array_key_exists($field, self::SORTABLE)) {
            return;
        }

        $this->sortDir = $this->sortField === $field && $this->sortDir === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
    }

    /**
     * Anggaran vs pengeluaran department pada tahun tersebut.
     * Pengeluaran sama dengan DepartmentBudget::totalPengeluaran (semua order kecuali Rejected).
     */
    private function ringkasan(): ?array
    {
        $budget = DepartmentBudget::where('department_id', $this->departmentId)->where('periode', $this->periode)->first();
        if (!$budget) {
            return null;
        }

        $orders = Order::where('department_id', $this->departmentId)
            ->whereYear('created_at', $this->periode)
            ->where('status', '!=', 'Rejected');

        $awal = (float) $budget->saldo_awal;
        $spent = (float) (clone $orders)->sum('total_cost');
        $persen = $awal > 0 ? round($spent / $awal * 100, 2) : 0;

        return [
            'saldo_awal'   => $awal,
            'total_spent'  => $spent,
            'saldo_sisa'   => max(0, $awal - $spent),
            'persen'       => $persen,
            'total_orders' => $orders->count(),
            'warna'        => $persen >= 100 ? 'bg-danger' : ($persen >= 75 ? 'bg-warning' : 'bg-success'),
        ];
    }

    public function render()
    {
        $department = $this->departmentId ? Department::find($this->departmentId) : null;
        $siap = $department && $this->periode;
        $ringkasan = $siap ? $this->ringkasan() : null;

        $rows = null;
        if ($siap) {
            $query = DB::table('orders as o')
                ->join('order_items as oi', 'o.id', '=', 'oi.order_id')
                ->join('barangs as b', 'oi.barang_id', '=', 'b.id')
                ->leftJoin('users as u', 'o.requester_id', '=', 'u.id')
                ->where('o.department_id', $department->id)
                ->whereYear('o.created_at', $this->periode)
                ->where('o.status', '!=', 'Rejected')
                ->where(fn ($q) => $q->whereNull('oi.is_approved')->orWhere('oi.is_approved', true))
                ->select('oi.id', 'o.created_at', 'b.nama_barang', 'oi.quantity')
                // price disimpan sebagai teks angka biasa (mis. "27000" atau "1166.667")
                ->selectRaw('CAST(oi.price AS DECIMAL(15,3)) as harga')
                ->selectRaw('oi.quantity * CAST(oi.price AS DECIMAL(15,3)) as total_harga');

            if (trim($this->search) !== '') {
                $search = trim($this->search);
                $query->where(fn ($q) => $q->where('b.nama_barang', 'like', "%{$search}%")
                    ->orWhere('u.name', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT('ORD-', LPAD(o.id, 5, '0')) like ?", ["%{$search}%"]));
            }

            $query->orderBy(self::SORTABLE[$this->sortField], $this->sortDir === 'asc' ? 'asc' : 'desc')->orderBy('oi.id', 'desc');
            $rows = $query->paginate((int) $this->perPage === -1 ? max((clone $query)->count(), 1) : (int) $this->perPage);
        }

        return view('livewire.laporan-budgeting-detail', [
            'department'  => $department,
            'departments' => Department::orderBy('kode')->get(['id', 'kode', 'nama_departemen']),
            'periodes'    => DepartmentBudget::distinct()->orderBy('periode', 'desc')->pluck('periode'),
            'ringkasan'   => $ringkasan,
            'siap'        => $siap,
            'rows'        => $rows,
        ]);
    }
}
