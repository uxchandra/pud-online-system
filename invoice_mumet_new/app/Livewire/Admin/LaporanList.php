<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Controller;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class LaporanList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'date_from', except: '')]
    public string $dateFrom = '';

    #[Url(as: 'date_to', except: '')]
    public string $dateTo = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'dateFrom', 'dateTo', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    private function filters(): array
    {
        return array_filter([
            'search' => trim($this->search),
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
        ], 'filled');
    }

    private function perPageValue(): int
    {
        if ($this->perPage === 'all') {
            return PHP_INT_MAX;
        }

        $perPage = (int) $this->perPage;

        return in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20;
    }

    public function render()
    {
        $query = LaporanController::filteredQuery($this->filters());

        // Ringkasan total untuk SEMUA data sesuai filter (bukan hanya halaman yang tampil).
        $totals = (clone $query)->reorder()->toBase()
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(grand_total), 0) as grand_total, COALESCE(SUM(dpp), 0) as ppn, COALESCE(SUM(pph), 0) as pph')
            ->first();

        return view('livewire.admin.laporan-list', [
            'invoices' => $query->paginate($this->perPageValue()),
            'totals' => $totals,
            'exportUrl' => route('admin.laporan.export', $this->filters()),
        ]);
    }
}
