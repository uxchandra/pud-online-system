<?php

namespace App\Livewire;

use App\Models\StoEvent;
use App\Models\StoStockSnapshot;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class HistoryStokTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'event', except: '')]
    public $eventId = '';

    public $scanFilter = 'all';
    public $discrepancyFilter = '';
    public $search = '';
    public $perPage = 10;

    public function updated($property)
    {
        if (in_array($property, ['eventId', 'scanFilter', 'discrepancyFilter', 'search', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $events = StoEvent::whereHas('stockSnapshots')->orderByDesc('reset_date')->get(['id', 'nama_event']);

        $rows = null;
        if ($this->eventId !== '') {
            $query = StoStockSnapshot::where('sto_event_id', $this->eventId)
                ->with('scannedByUser:id,name')
                ->orderByDesc('is_scanned')
                ->orderBy('kode_barang');

            if ($this->scanFilter === 'sto') {
                $query->where('is_scanned', true);
            } elseif ($this->scanFilter === 'no_sto') {
                $query->where('is_scanned', false);
            }

            // Filter selisih hanya berlaku untuk item yang di-STO
            if ($this->discrepancyFilter === 'minus') {
                $query->where('is_scanned', true)->where('selisih', '<', 0);
            } elseif ($this->discrepancyFilter === 'surplus') {
                $query->where('is_scanned', true)->where('selisih', '>', 0);
            }

            $search = trim($this->search);
            if ($search !== '') {
                $query->where(fn ($q) => $q->where('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%"));
            }

            $perPage = (int) $this->perPage === -1 ? max($query->count(), 1) : (int) $this->perPage;
            $rows = $query->paginate($perPage);
        }

        return view('livewire.history-stok-table', compact('events', 'rows'));
    }
}
