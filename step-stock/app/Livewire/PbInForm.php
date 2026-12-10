<?php

namespace App\Livewire;

use App\Livewire\Concerns\KeranjangBarang;
use App\Models\Barang;
use App\Models\PbDetail;
use App\Models\PbIn;
use App\Services\InvoiceSync;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Buat / revisi PB (permintaan pembelian barang ke purchasing).
 * Barang awal bisa datang dari Laporan Stok (?barang_ids[]=..), jumlah default = stok maksimum - stok.
 */
class PbInForm extends Component
{
    use KeranjangBarang;

    #[Locked]
    public $pbId = null;

    public $nomor_pb = '';
    public $catatan = '';

    public function mount($pbId = null, array $barangIds = [])
    {
        if ($pbId) {
            $pb = PbIn::with('details.barang')->findOrFail($pbId);
            // PB alur baru sudah dikirim ke sistem invoice: perubahan dilakukan manager di sana
            abort_if($pb->uuid, 403, 'PB ini sudah dikirim ke sistem invoice dan hanya bisa diubah oleh Manager di sana.');
            $this->pbId = $pb->id;
            $this->nomor_pb = $pb->nomor_pb;
            $this->catatan = (string) $pb->catatan;
            $this->items = $pb->details->filter(fn ($d) => $d->barang)
                ->map(fn ($d) => array_merge($this->itemBaru($d->barang), ['qty' => (int) $d->jumlah]))
                ->values()->all();
            return;
        }

        foreach (Barang::whereIn('id', $barangIds)->get() as $b) {
            $this->items[] = $this->itemBaru($b);
        }
    }

    protected function itemBaru(Barang $b): array
    {
        return [
            'id'   => $b->id,
            'kode' => $b->kode,
            'nama' => $b->nama_barang,
            'stok' => (int) $b->stok,
            'min'  => (int) $b->stok_minimum,
            'max'  => (int) $b->stok_maximum,
            'uom'  => $b->uom,
            // Usulan jumlah: sampai stok maksimum (minimal 1)
            'qty'  => max(1, (int) $b->stok_maximum - (int) $b->stok),
        ];
    }

    public function simpan()
    {
        $this->validate([
            'nomor_pb'    => ['required', 'string', 'max:50', Rule::unique('pb_in', 'nomor_pb')->ignore($this->pbId)],
            'catatan'     => 'nullable|string|max:1000',
            'items'       => 'required|array|min:1',
            'items.*.qty' => 'required|integer|min:1',
        ], [
            'nomor_pb.required'    => 'Nomor PB wajib diisi.',
            'nomor_pb.unique'      => 'Nomor PB sudah digunakan, silakan pakai nomor lain.',
            'items.required'       => 'Minimal harus ada satu barang.',
            'items.min'            => 'Minimal harus ada satu barang.',
            'items.*.qty.required' => 'Jumlah wajib diisi.',
            'items.*.qty.min'      => 'Jumlah minimal 1.',
        ]);

        DB::transaction(function () {
            if (!$this->pbId) {
                // Sinkronisasi aktif: PB dikirim ke sistem invoice untuk disetujui Manager (alur baru)
                $sinkron = InvoiceSync::aktif();

                $pb = PbIn::create([
                    'uuid'              => $sinkron ? (string) Str::uuid() : null,
                    'nomor_pb'          => trim($this->nomor_pb),
                    'status'            => 'pending',
                    'tanggal_pengajuan' => now(),
                    'catatan'           => $this->catatan ?: null,
                    'created_by'        => Auth::id(),
                ]);
                foreach ($this->items as $it) {
                    PbDetail::create([
                        'pb_in_id'       => $pb->id,
                        'barang_id'      => $it['id'],
                        'jumlah'         => (int) $it['qty'],
                        'uuid'           => $sinkron ? (string) Str::uuid() : null,
                        'jumlah_diminta' => $sinkron ? (int) $it['qty'] : null,
                    ]);
                }

                if ($sinkron) {
                    app(InvoiceSync::class)->kirimPb($pb);
                }
                return;
            }

            // Revisi: detail lama diperbarui, barang baru mengikuti status PB, barang yang dihapus ikut dihapus
            $pb = PbIn::with('details')->lockForUpdate()->findOrFail($this->pbId);
            abort_if($pb->uuid, 403, 'PB ini sudah dikirim ke sistem invoice dan hanya bisa diubah oleh Manager di sana.');
            $pb->update(['nomor_pb' => trim($this->nomor_pb), 'catatan' => $this->catatan ?: null]);

            $lama = $pb->details->keyBy('barang_id');
            $status = in_array($pb->status, ['approved', 'rejected']) ? $pb->status : 'pending';
            foreach ($this->items as $it) {
                if ($d = $lama->get($it['id'])) {
                    $d->update(['jumlah' => (int) $it['qty']]);
                } else {
                    PbDetail::create([
                        'pb_in_id'     => $pb->id,
                        'barang_id'    => $it['id'],
                        'jumlah'       => (int) $it['qty'],
                        'status'       => $status,
                        'approved_by'  => $status !== 'pending' ? $pb->approved_by : null,
                        'approved_at'  => $status !== 'pending' ? $pb->approved_at : null,
                        'qty_diterima' => 0,
                    ]);
                }
            }
            $pb->details()->whereNotIn('barang_id', array_column($this->items, 'id'))->delete();
        });

        session()->flash('success', match (true) {
            (bool) $this->pbId   => 'PB berhasil direvisi.',
            InvoiceSync::aktif() => 'Permintaan barang disimpan dan dikirim ke Manager (sistem invoice) untuk disetujui.',
            default              => 'Permintaan barang berhasil disimpan.',
        });
        $this->redirectRoute('pb-in.index', navigate: true);
    }

    public function render()
    {
        return view('livewire.pb-in-form', ['pb' => $this->pbId ? PbIn::find($this->pbId) : null]);
    }
}
