<?php

namespace App\Livewire;

use App\Models\Barang;
use App\Models\StoEvent;
use App\Models\StoItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Scan label barang saat stock opname: scan kode -> isi stok aktual (baru / tambah / ganti qty).
 */
class ScanLabelSto extends Component
{
    public $kode = '';

    // Barang hasil scan & mode simpan: new | tambah | replace
    public $barangId = null;
    public $mode = 'new';
    public $qty = '';

    private function eventAktif(): ?StoEvent
    {
        return StoEvent::where('status', 'active')->first();
    }

    public function scan()
    {
        $kode = trim($this->kode);
        $this->kode = '';
        $this->resetErrorBag();
        if ($kode === '') {
            return;
        }

        $event = $this->eventAktif();
        if (!$event) {
            $this->dispatch('scan-sto-notify', icon: 'error', pesan: 'Tidak ada event STO aktif.');
            return;
        }

        $barang = Barang::where('kode', $kode)->first();
        if (!$barang) {
            $this->dispatch('scan-sto-notify', icon: 'error', pesan: "Kode barang \"{$kode}\" tidak ditemukan.");
            return;
        }

        $this->barangId = $barang->id;
        $this->qty = '';
        $sudah = StoItem::where('sto_event_id', $event->id)->where('barang_id', $barang->id)->first();

        if ($sudah) {
            // Tanya dulu: tambah qty atau ganti qty
            $this->dispatch('scan-sto-sudah', kode: $barang->kode, nama: $barang->nama_barang, qty: $sudah->stok_aktual);
            return;
        }

        $this->mode = 'new';
        $this->dispatch('scan-sto-buka');
    }

    public function pilihMode($mode)
    {
        $this->mode = in_array($mode, ['tambah', 'replace'], true) ? $mode : 'new';
        $this->dispatch('scan-sto-buka');
    }

    public function simpan()
    {
        $this->validate(['qty' => 'required|integer|min:0'], [
            'qty.required' => 'Qty wajib diisi!',
            'qty.integer'  => 'Qty harus angka bulat!',
            'qty.min'      => 'Qty tidak boleh minus!',
        ]);

        $event = $this->eventAktif();
        $barang = Barang::find($this->barangId);
        if (!$event || !$barang) {
            $this->dispatch('scan-sto-notify', icon: 'error', pesan: 'Tidak ada event STO aktif atau barang tidak ditemukan.');
            return;
        }

        $qty = (int) $this->qty;
        $item = StoItem::where('sto_event_id', $event->id)->where('barang_id', $barang->id)->first();

        if ($item && $this->mode === 'new') {
            // Sudah discan oleh orang lain sementara modal terbuka
            $this->dispatch('scan-sto-notify', icon: 'warning', pesan: 'Barang sudah discan. Scan ulang untuk memilih Tambah atau Replace.');
            return;
        }

        if ($item) {
            $baru = $this->mode === 'tambah' ? $item->stok_aktual + $qty : $qty;
            $item->update(['stok_aktual' => $baru, 'selisih' => $baru - $barang->stok, 'waktu_scan' => now()]);
            $pesan = $this->mode === 'tambah' ? 'Qty STO berhasil ditambah.' : 'Qty STO berhasil diganti.';
        } else {
            StoItem::create([
                'sto_event_id' => $event->id,
                'barang_id'    => $barang->id,
                'stok_sistem'  => $barang->stok,
                'stok_aktual'  => $qty,
                'selisih'      => $qty - $barang->stok,
                'scanned_by'   => Auth::id(),
                'waktu_scan'   => now(),
                'status'       => 'open',
            ]);
            $pesan = 'Data berhasil disimpan.';
        }

        $this->reset('barangId', 'mode', 'qty');
        $this->dispatch('scan-sto-tersimpan', pesan: $pesan);
    }

    public function batal()
    {
        $this->reset('barangId', 'mode', 'qty');
        $this->resetErrorBag();
    }

    public function render()
    {
        $event = $this->eventAktif();
        $barang = $this->barangId ? Barang::find($this->barangId) : null;

        return view('livewire.scan-label-sto', [
            'event'     => $event,
            'totalScan' => $event ? StoItem::where('sto_event_id', $event->id)->count() : 0,
            'barang'    => $barang,
            'qtySaatIni' => $barang && $event
                ? StoItem::where('sto_event_id', $event->id)->where('barang_id', $barang->id)->value('stok_aktual')
                : null,
            'scanner'   => auth()->user()->role->role === 'admin scanner',
        ]);
    }
}
