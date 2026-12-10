<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class HistoryOrderTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    private const SORTABLE = [
        'tanggal'    => 'o.tanggal_order',
        'department' => 'd.kode',
        'item'       => 'total_items',
        'status'     => 'o.status',
    ];

    public $search = '';
    public $perPage = 10;
    public $sortField = 'tanggal';
    public $sortDir = 'desc';

    // Isi form filter; baru berlaku setelah tombol Terapkan
    public $tanggalMulai = '';
    public $tanggalSelesai = '';
    public $filterMulai = '';
    public $filterSelesai = '';

    public $detailId = null;

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function sortBy($field)
    {
        if (!isset(self::SORTABLE[$field])) {
            return;
        }
        $this->sortDir = $this->sortField === $field && $this->sortDir === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
        $this->resetPage();
    }

    public function terapkanFilter()
    {
        $this->resetErrorBag();
        if ($this->tanggalMulai && $this->tanggalSelesai) {
            if ($this->tanggalMulai > $this->tanggalSelesai) {
                $this->addError('tanggalMulai', 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
                return;
            }
            if (now()->parse($this->tanggalMulai)->diffInDays(now()->parse($this->tanggalSelesai)) > 365) {
                $this->addError('tanggalMulai', 'Range tanggal maksimal 1 tahun.');
                return;
            }
        }
        $this->filterMulai = $this->tanggalMulai;
        $this->filterSelesai = $this->tanggalSelesai;
        $this->resetPage();
    }

    public function resetFilter()
    {
        $this->reset('tanggalMulai', 'tanggalSelesai', 'filterMulai', 'filterSelesai', 'search');
        $this->resetErrorBag();
        $this->resetPage();
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    // Department milik user (department utama & kedua)
    private function departmentUser($user): array
    {
        return array_values(array_filter([$user->department_id, $user->department_id_2]));
    }

    // Admin/kepala divisi hanya melihat order department-nya sendiri
    private function batasiRole($query, string $kolom, $user, string $role)
    {
        $dept = $this->departmentUser($user);
        if (in_array($role, ['admin divisi', 'kepala divisi']) && $dept) {
            $query->whereIn($kolom, $dept);
        }
        return $query;
    }

    public function render()
    {
        $user = Auth::user();
        $role = $user->role->role;

        $query = DB::table('orders as o')
            ->join('departments as d', 'o.department_id', '=', 'd.id')
            ->join('users as u', 'o.requester_id', '=', 'u.id')
            ->whereIn('o.status', ['Completed', 'Rejected'])
            ->select([
                'o.id', 'o.tanggal_order', 'o.status', 'o.department_id',
                'd.kode as department_code', 'd.nama_departemen', 'u.name as requester_name',
                DB::raw('(SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) as total_items'),
            ]);

        $this->batasiRole($query, 'o.department_id', $user, $role);

        if ($this->filterMulai && $this->filterSelesai) {
            $query->whereBetween('o.tanggal_order', [$this->filterMulai, $this->filterSelesai . ' 23:59:59']);
        }

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('d.nama_departemen', 'like', "%{$search}%")
                ->orWhere('d.kode', 'like', "%{$search}%")
                ->orWhere('o.status', 'like', "%{$search}%")
                ->orWhere('u.name', 'like', "%{$search}%")
                ->orWhere('o.tanggal_order', 'like', "%{$search}%"));
        }

        $query->orderBy(self::SORTABLE[$this->sortField] ?? 'o.tanggal_order', $this->sortDir === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('o.id');

        $perPage = (int) $this->perPage === -1 ? max((clone $query)->count(), 1) : (int) $this->perPage;

        $detailOrder = null;
        if ($this->detailId) {
            $detailOrder = $this->batasiRole(Order::query(), 'department_id', $user, $role)
                ->with(['requester', 'department', 'orderItems.barang', 'approvedByKadiv', 'approvedByKagud'])
                ->find($this->detailId);
        }

        return view('livewire.history-order-table', [
            'orders'      => $query->paginate($perPage),
            'role'        => $role,
            'deptUser'    => $this->departmentUser($user),
            'detailOrder' => $detailOrder,
        ]);
    }
}
