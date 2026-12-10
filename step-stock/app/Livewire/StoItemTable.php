<?php

namespace App\Livewire;

use App\Models\StoEvent;
use App\Models\StoItem;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class StoItemTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    private const SORTABLE = [
        'waktu'   => 'sto_items.created_at',
        'kode'    => 'barangs.kode',
        'nama'    => 'barangs.nama_barang',
        'selisih' => 'sto_items.selisih',
    ];

    // '' = item dari event yang sedang active
    #[Url(as: 'event', except: '')]
    public $eventId = '';

    public $selisihFilter = '';
    public $search = '';
    public $perPage = 25;
    public $sortField = 'waktu';
    public $sortDir = 'desc';

    // Form edit
    public $itemId = null;
    public $stok_aktual = '';
    public $reason = '';
    public $catatan = '';

    public function mount()
    {
        // Default: event yang sedang active (sama dengan perilaku lama)
        if ($this->eventId === '' && ($aktif = StoEvent::where('status', 'active')->value('id'))) {
            $this->eventId = (string) $aktif;
        }
    }

    public function updated($property)
    {
        if (in_array($property, ['eventId', 'selisihFilter', 'search', 'perPage'])) {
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

    // Item yang sudah close (stok sudah diterapkan saat reset) tidak boleh diubah / dihapus
    private function itemTerbuka($id): ?StoItem
    {
        $item = StoItem::findOrFail($id);
        if ($item->status === 'close') {
            $this->dispatch('sto-item-notify', icon: 'error', pesan: 'Item sudah close, tidak bisa diubah.');
            return null;
        }
        return $item;
    }

    public function edit($id)
    {
        $this->resetForm();
        if (!$item = $this->itemTerbuka($id)) {
            return;
        }
        $this->itemId = $item->id;
        $this->stok_aktual = (string) $item->stok_aktual;
        $this->reason = (string) $item->reason;
        $this->catatan = (string) $item->catatan;
    }

    public function simpan()
    {
        $this->validate([
            'stok_aktual' => 'required|integer|min:0',
            'reason'      => 'nullable|string|max:500',
            'catatan'     => 'nullable|string|max:255',
        ], [
            'stok_aktual.required' => 'Stok aktual wajib diisi!',
            'stok_aktual.min'      => 'Stok aktual tidak boleh minus!',
        ]);

        if (!$item = $this->itemTerbuka($this->itemId)) {
            return;
        }

        $item->update([
            'stok_aktual' => (int) $this->stok_aktual,
            'selisih'     => (int) $this->stok_aktual - $item->stok_sistem,
            'reason'      => $this->reason ?: null,
            'catatan'     => $this->catatan ?: null,
        ]);

        $this->resetForm();
        $this->dispatch('sto-item-tersimpan', pesan: 'Data STO berhasil diperbarui.');
    }

    public function hapus($id)
    {
        if ($item = $this->itemTerbuka($id)) {
            $item->delete();
            $this->dispatch('sto-item-notify', icon: 'success', pesan: 'Data STO berhasil dihapus.');
        }
    }

    public function resetForm()
    {
        $this->reset('itemId', 'stok_aktual', 'reason', 'catatan');
        $this->resetErrorBag();
    }

    public function render()
    {
        $query = StoItem::query()
            ->join('barangs', 'barangs.id', '=', 'sto_items.barang_id')
            ->select('sto_items.*', 'barangs.kode as kode_barang', 'barangs.nama_barang', 'barangs.size')
            ->with('scannedByUser:id,name');

        if ($this->eventId !== '') {
            $query->where('sto_items.sto_event_id', $this->eventId);
        } else {
            $query->whereIn('sto_items.sto_event_id', StoEvent::where('status', 'active')->select('id'));
        }

        match ($this->selisihFilter) {
            'sesuai' => $query->where('sto_items.selisih', 0),
            'kurang' => $query->where('sto_items.selisih', '<', 0),
            'lebih'  => $query->where('sto_items.selisih', '>', 0),
            default  => null,
        };

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('barangs.kode', 'like', "%{$search}%")
                ->orWhere('barangs.nama_barang', 'like', "%{$search}%")
                ->orWhere('sto_items.reason', 'like', "%{$search}%"));
        }

        // Ringkasan selisih untuk event terpilih (sebelum filter selisih & pencarian)
        $ringkasan = StoItem::query()
            ->when($this->eventId !== '', fn ($q) => $q->where('sto_event_id', $this->eventId),
                fn ($q) => $q->whereIn('sto_event_id', StoEvent::where('status', 'active')->select('id')))
            ->selectRaw('COUNT(*) as total, SUM(selisih = 0) as sesuai, SUM(selisih < 0) as minus, SUM(selisih > 0) as surplus,
                SUM(selisih < 0 AND (reason IS NULL OR TRIM(reason) = "")) as tanpa_reason')
            ->first();

        $query->orderBy(self::SORTABLE[$this->sortField] ?? 'sto_items.created_at', $this->sortDir === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('sto_items.id');

        $perPage = (int) $this->perPage === -1 ? max((clone $query)->count(), 1) : (int) $this->perPage;

        return view('livewire.sto-item-table', [
            'items'     => $query->paginate($perPage),
            'events'    => StoEvent::orderByDesc('id')->get(['id', 'nama_event', 'status']),
            'ringkasan' => $ringkasan,
            'itemEdit'  => $this->itemId ? StoItem::with('barang:id,kode,nama_barang,size', 'stoEvent:id,nama_event')->find($this->itemId) : null,
        ]);
    }
}
