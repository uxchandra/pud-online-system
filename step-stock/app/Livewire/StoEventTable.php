<?php

namespace App\Livewire;

use App\Models\StoEvent;
use App\Models\StoItem;
use App\Models\StoStockSnapshot;
use App\Services\StoService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

class StoEventTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    public $eventId = null;
    public $nama_event = '';
    public $tanggal_mulai = '';
    public $tanggal_selesai = '';
    public $status = 'draft';
    public $keterangan = '';

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function create()
    {
        $this->resetForm();
    }

    public function edit($id)
    {
        $this->resetForm();
        $e = StoEvent::findOrFail($id);
        $this->eventId = $e->id;
        $this->nama_event = $e->nama_event;
        $this->tanggal_mulai = $e->tanggal_mulai?->format('Y-m-d') ?? '';
        $this->tanggal_selesai = $e->tanggal_selesai?->format('Y-m-d') ?? '';
        $this->status = $e->status;
        $this->keterangan = (string) $e->keterangan;
    }

    public function simpan()
    {
        $this->validate([
            'nama_event'      => 'required',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status'          => 'required|in:draft,active,closed',
        ], [
            'nama_event.required'            => 'Nama event wajib diisi!',
            'tanggal_mulai.required'         => 'Tanggal mulai wajib diisi!',
            'tanggal_selesai.required'       => 'Tanggal selesai wajib diisi!',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai!',
            'status.in'                      => 'Status harus draft, active, atau closed!',
        ]);

        $data = [
            'nama_event'      => $this->nama_event,
            'tanggal_mulai'   => $this->tanggal_mulai,
            'tanggal_selesai' => $this->tanggal_selesai,
            'keterangan'      => $this->keterangan ?: null,
            'status'          => $this->status,
        ];

        if ($this->eventId) {
            StoEvent::findOrFail($this->eventId)->update($data);
        } else {
            StoEvent::create($data + ['created_by' => Auth::id()]);
        }

        $pesan = $this->eventId ? 'Event STO berhasil diperbarui.' : 'Event STO berhasil dibuat.';
        $this->resetForm();
        $this->dispatch('sto-event-tersimpan', pesan: $pesan);
    }

    public function hapus($id)
    {
        $event = StoEvent::findOrFail($id);

        // Data scan & snapshot terikat ke event (foreign key), event yang sudah dipakai tidak boleh dihapus
        if (StoItem::where('sto_event_id', $event->id)->exists() || StoStockSnapshot::where('sto_event_id', $event->id)->exists()) {
            $this->dispatch('sto-event-notify', icon: 'error', pesan: 'Event sudah memiliki data scan STO, tidak bisa dihapus.');
            return;
        }

        $event->delete();
        $this->dispatch('sto-event-notify', icon: 'success', pesan: 'Event STO berhasil dihapus.');
    }

    public function toggleBlocking($id)
    {
        $e = StoEvent::findOrFail($id);
        if ($e->status !== 'active') {
            $this->dispatch('sto-event-notify', icon: 'error', pesan: 'Hanya event berstatus active yang dapat diaktifkan mode blocking.');
            return;
        }

        $e->update(['is_blocking' => !$e->is_blocking]);
        $this->dispatch('sto-event-notify', icon: 'success', pesan: $e->is_blocking
            ? 'Mode blocking STO aktif. Kepala Divisi dan Admin Divisi tidak dapat mengakses sistem.'
            : 'Mode blocking STO nonaktif. Semua user dapat mengakses sistem.');
    }

    public function resetStok($id, StoService $sto)
    {
        try {
            $sto->resetStok(StoEvent::findOrFail($id));
        } catch (RuntimeException $e) {
            $this->dispatch('sto-event-notify', icon: 'error', pesan: $e->getMessage());
            return;
        }
        $this->dispatch('sto-event-notify', icon: 'success', pesan: 'Stok berhasil direset dan event telah ditutup.');
    }

    public function resetForm()
    {
        $this->reset('eventId', 'nama_event', 'tanggal_mulai', 'tanggal_selesai', 'status', 'keterangan');
        $this->resetErrorBag();
    }

    public function render()
    {
        $query = StoEvent::query()->orderByDesc('id');

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('nama_event', 'like', "%{$search}%")->orWhere('status', 'like', "%{$search}%"));
        }

        return view('livewire.sto-event-table', ['events' => $query->paginate($this->perPage)]);
    }
}
