<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Admin\LaporanDepartmentController;
use App\Models\Department;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Menu Rekap Department: barang PB General per department, dari diminta sampai diterima.
 */
class LaporanDepartment extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'from', except: '')]
    public string $dateFrom = '';

    #[Url(as: 'to', except: '')]
    public string $dateTo = '';

    #[Url(as: 'dept', except: '')]
    public string $departmentId = '';

    #[Url(except: '')]
    public string $status = '';

    public function updated($property): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset('search', 'dateFrom', 'dateTo', 'departmentId', 'status');
        $this->resetPage();
    }

    private function filter(): array
    {
        return array_filter([
            'search'        => $this->search,
            'date_from'     => $this->dateFrom,
            'date_to'       => $this->dateTo,
            'department_id' => $this->departmentId,
            'status'        => array_key_exists($this->status, LaporanDepartmentController::STATUS_BARIS) ? $this->status : '',
        ], fn ($v) => $v !== '');
    }

    public function render()
    {
        $semua = LaporanDepartmentController::baris($this->filter(), auth()->user());
        $perPage = 25;
        $halaman = $this->getPage();

        $baris = new LengthAwarePaginator($semua->forPage($halaman, $perPage)->values(), $semua->count(), $perPage, $halaman);

        $lihatSemua = auth()->user()->can('laporan_department.view_all');

        return view('livewire.admin.laporan-department', [
            'baris'      => $baris,
            'ringkasan'  => [
                'Baris barang'      => $semua->count(),
                'Belum PO'          => $semua->where('status', 'belum_po')->count(),
                'Dalam proses'      => $semua->whereIn('status', ['proses', 'sebagian'])->count(),
                'Selesai diterima'  => $semua->where('status', 'selesai')->count(),
            ],
            'lihatSemua'  => $lihatSemua,
            'departments' => $lihatSemua ? Department::orderBy('name')->get(['id', 'name']) : collect(),
            'exportUrl'   => route('admin.laporan.department.export', $this->filter()),
        ]);
    }
}
