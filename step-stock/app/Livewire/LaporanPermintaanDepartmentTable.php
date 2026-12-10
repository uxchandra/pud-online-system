<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\Order;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanPermintaanDepartmentTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public Department $department;
    public $search = '';
    public $perPage = 10;

    // Modal detail
    public $detailId = null;

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    public function render()
    {
        $query = Order::where('department_id', $this->department->id)
            ->with('requester:id,name')
            ->withCount('orderItems');

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $query->where(fn ($q) => $q->whereHas('requester', fn ($r) => $r->where('name', 'like', "%{$search}%"))
                ->orWhere('status', 'like', "%{$search}%")
                ->orWhere('keterangan', 'like', "%{$search}%")
                ->orWhere('created_at', 'like', "%{$search}%"));
        }

        return view('livewire.laporan-permintaan-department-table', [
            'orders'      => $query->latest()->paginate($this->perPage),
            'detailOrder' => $this->detailId
                ? Order::where('department_id', $this->department->id)
                    ->with(['requester', 'department', 'orderItems.barang', 'approvedByKadiv', 'approvedByKagud'])
                    ->find($this->detailId)
                : null,
        ]);
    }
}
