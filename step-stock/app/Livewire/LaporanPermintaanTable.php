<?php

namespace App\Livewire;

use App\Models\Department;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanPermintaanTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Isian form filter; baru berlaku setelah tombol Filter ditekan
    public $tanggalMulai = '';
    public $tanggalSelesai = '';
    public $departmentId = '';
    public $filter = ['tanggal_mulai' => '', 'tanggal_selesai' => '', 'department_id' => ''];

    public $search = '';
    public $perPage = 10;
    public $sortDir = 'asc';

    /** Role yang boleh melihat permintaan semua department */
    private const SEMUA_DEPARTMENT = ['kepala gudang', 'admin gudang', 'superadmin', 'manager'];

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
        $this->filter = ['tanggal_mulai' => $this->tanggalMulai, 'tanggal_selesai' => $this->tanggalSelesai, 'department_id' => $this->departmentId];
        $this->resetPage();
    }

    public function resetFilter()
    {
        $this->reset('tanggalMulai', 'tanggalSelesai', 'departmentId', 'filter', 'search');
        $this->resetPage();
    }

    public function urutTanggal()
    {
        $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
    }

    public function render()
    {
        $user = Auth::user();
        $semuaDept = in_array($user->role->role, self::SEMUA_DEPARTMENT);
        $deptIds = OrderService::userDepartmentIds($user);
        $deptFilter = $this->filter['department_id'];

        // Satu baris per item dari permintaan yang sudah selesai
        $query = DB::table('orders as o')
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('barangs as b', 'b.id', '=', 'oi.barang_id')
            ->join('departments as d', 'd.id', '=', 'o.department_id')
            ->where('o.status', 'Completed')
            ->select('oi.id', 'o.created_at', 'd.kode as department_kode', 'b.nama_barang', 'oi.quantity')
            // Divisi hanya melihat department-nya sendiri
            ->when(!$semuaDept, fn ($q) => $q->whereIn('o.department_id', $deptIds))
            ->when($deptFilter && ($semuaDept || in_array((int) $deptFilter, $deptIds)), fn ($q) => $q->where('o.department_id', $deptFilter))
            ->when($this->filter['tanggal_mulai'], fn ($q, $t) => $q->whereDate('o.created_at', '>=', $t))
            ->when($this->filter['tanggal_selesai'], fn ($q, $t) => $q->whereDate('o.created_at', '<=', $t));

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $query->where(fn ($q) => $q->where('b.nama_barang', 'like', "%{$search}%")
                ->orWhere('d.kode', 'like', "%{$search}%")
                ->orWhereRaw("DATE_FORMAT(o.created_at, '%d-%m-%Y') like ?", ["%{$search}%"]));
        }

        $query->orderBy('o.created_at', $this->sortDir === 'desc' ? 'desc' : 'asc')->orderBy('oi.id');
        $rows = $query->paginate((int) $this->perPage === -1 ? max((clone $query)->count(), 1) : (int) $this->perPage);

        $departments = $semuaDept ? Department::orderBy('kode')->get() : Department::whereIn('id', $deptIds)->orderBy('kode')->get();

        return view('livewire.laporan-permintaan-table', [
            'rows'           => $rows,
            'departments'    => $departments,
            // Kolom/filter department hanya perlu kalau bisa melihat lebih dari satu department
            'tampilDept'     => $semuaDept || count($deptIds) > 1,
            'queryFilter'    => http_build_query(array_filter($this->filter)),
        ]);
    }
}
