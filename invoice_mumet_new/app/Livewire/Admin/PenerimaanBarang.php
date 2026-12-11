<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneralDelivery;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Menu Penerimaan Barang: admin department mengonfirmasi surat jalan PO General yang dikirim supplier
 * (diterima penuh, sebagian, atau ditolak). Hanya SJ untuk PO dari PB department sendiri,
 * kecuali punya izin penerimaan.view_all. Konfirmasi butuh izin penerimaan.confirm.
 */
class PenerimaanBarang extends Component
{
    use WithFileUploads, WithPagination;

    /** menunggu | riwayat */
    #[Url(except: 'menunggu')]
    public string $tab = 'menunggu';

    #[Url(except: '')]
    public string $search = '';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public ?int $detailId = null;

    // Form konfirmasi
    public ?int $konfirmasiId = null;
    /** [general_delivery_item_id => qty diterima] */
    public array $qtyTerima = [];
    public string $catatanTerima = '';
    public $fotoSj = null;
    public bool $modeTolak = false;

    public function updated($property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = $tab === 'riwayat' ? 'riwayat' : 'menunggu';
        $this->resetPage();
    }

    public function lihat(int $id): void
    {
        $this->detailId = $id;
    }

    public function tutupDetail(): void
    {
        $this->reset('detailId');
    }

    public function bukaKonfirmasi(int $id): void
    {
        $this->pastikanBolehKonfirmasi();
        $sj = $this->query()->with('items')->findOrFail($id);

        if (! $sj->menungguKonfirmasi()) {
            $this->toast('error', 'Surat jalan ini sudah dikonfirmasi atau dibatalkan.');
            return;
        }

        $this->resetValidation();
        $this->reset('detailId', 'catatanTerima', 'fotoSj', 'modeTolak');
        $this->konfirmasiId = $sj->id;
        // Default: diterima sesuai qty kirim; ubah bila ada kekurangan/rusak
        $this->qtyTerima = $sj->items->mapWithKeys(fn ($item) => [$item->id => (float) $item->qty_kirim])->all();
    }

    public function tutupKonfirmasi(): void
    {
        $this->reset('konfirmasiId', 'qtyTerima', 'catatanTerima', 'fotoSj', 'modeTolak');
        $this->resetValidation();
    }

    public function konfirmasi(): void
    {
        $this->pastikanBolehKonfirmasi();

        $rules = [
            'catatanTerima' => [$this->modeTolak ? 'required' : 'nullable', 'string', 'max:1000'],
            'fotoSj'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
        if (! $this->modeTolak) {
            $rules['qtyTerima'] = ['required', 'array'];
            $rules['qtyTerima.*'] = ['required', 'numeric', 'min:0'];
        }
        $this->validate($rules, [
            'catatanTerima.required' => 'Alasan penolakan wajib diisi.',
            'qtyTerima.*.required'   => 'Qty diterima wajib diisi.',
            'qtyTerima.*.min'        => 'Qty tidak boleh minus.',
        ], ['fotoSj' => 'foto surat jalan']);

        $hasil = DB::transaction(function () {
            $sj = $this->query()->with('items')->lockForUpdate()->findOrFail($this->konfirmasiId);
            if (! $sj->menungguKonfirmasi()) {
                return ['error', 'Surat jalan ini sudah dikonfirmasi atau dibatalkan.'];
            }

            if ($this->modeTolak) {
                $status = GeneralDelivery::STATUS_REJECTED;
                $sj->items->each->update(['qty_terima' => 0]);
            } else {
                // Cek semua qty dulu; baru disimpan bila semuanya valid
                $kurang = false;
                $totalTerima = 0;
                $qtyValid = [];
                foreach ($sj->items as $item) {
                    $qty = round((float) ($this->qtyTerima[$item->id] ?? 0), 2);
                    if ($qty > $item->qty_kirim) {
                        $this->addError("qtyTerima.{$item->id}", 'Melebihi qty kirim (' . ($item->qty_kirim + 0) . ').');
                        return null;
                    }
                    $kurang = $kurang || $qty < $item->qty_kirim;
                    $totalTerima += $qty;
                    $qtyValid[$item->id] = $qty;
                }
                if ($totalTerima <= 0) {
                    $this->addError('qtyTerima', 'Tidak ada barang yang diterima. Gunakan tombol Tolak bila semua barang ditolak.');
                    return null;
                }
                // Penerimaan sebagian wajib dijelaskan
                if ($kurang && trim($this->catatanTerima) === '') {
                    $this->addError('catatanTerima', 'Jelaskan kenapa barang tidak diterima penuh (kurang, rusak, dll).');
                    return null;
                }
                $status = $kurang ? GeneralDelivery::STATUS_PARTIAL : GeneralDelivery::STATUS_RECEIVED;
                foreach ($sj->items as $item) {
                    $item->update(['qty_terima' => $qtyValid[$item->id]]);
                }
            }

            $sj->update([
                'status'         => $status,
                'tanggal_terima' => now(),
                'diterima_oleh'  => auth()->id(),
                'catatan_terima' => trim($this->catatanTerima) ?: null,
                'foto_sj'        => $this->fotoSj?->store("penerimaan-barang/{$sj->id}", 'local'),
            ]);

            return ['success', "Surat jalan {$sj->nomor_sj}: " . GeneralDelivery::STATUS_LABEL[$status] . '.'];
        });

        if (! $hasil) {
            return; // ada error validasi (belum ada yang disimpan)
        }

        $this->tutupKonfirmasi();
        $this->toast(...$hasil);
    }

    private function query()
    {
        return GeneralDelivery::terlihatOleh(auth()->user());
    }

    private function pastikanBolehKonfirmasi(): void
    {
        abort_unless(auth()->user()->can('penerimaan.confirm'), 403);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('toast', type: $type, message: $message);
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
        $search = trim($this->search);
        $dasar = fn () => $this->query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nomor_sj', 'like', "%{$search}%")
                ->orWhereHas('purchaseOrder', fn ($q) => $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('pbGeneral', fn ($q) => $q->where('nomor', 'like', "%{$search}%")))
                ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%")))));

        $jumlahMenunggu = $dasar()->where('status', GeneralDelivery::STATUS_SHIPPED)->count();

        $daftar = $dasar()
            ->with('supplier.company', 'purchaseOrder:id,po_number,pb_general_id', 'purchaseOrder.pbGeneral:id,nomor,department_id', 'purchaseOrder.pbGeneral.department:id,name', 'penerima:id,name')
            ->withSum('items', 'qty_kirim')
            ->withSum('items', 'qty_terima')
            ->withCount('items')
            ->when($this->tab === 'riwayat',
                fn ($q) => $q->where('status', '!=', GeneralDelivery::STATUS_SHIPPED)->orderByDesc('tanggal_terima')->orderByDesc('id'),
                fn ($q) => $q->where('status', GeneralDelivery::STATUS_SHIPPED)->orderBy('tanggal_kirim')->orderBy('id'))
            ->paginate($this->perPageValue());

        $idModal = $this->konfirmasiId ?? $this->detailId;
        $modal = $idModal
            ? $this->query()->with('items', 'supplier.company', 'purchaseOrder.pbGeneral.department', 'penerima')->find($idModal)
            : null;

        return view('livewire.admin.penerimaan-barang', [
            'daftar'         => $daftar,
            'jumlahMenunggu' => $jumlahMenunggu,
            'modal'          => $modal,
            'bolehKonfirmasi' => auth()->user()->can('penerimaan.confirm'),
            'lihatSemua'     => auth()->user()->can('penerimaan.view_all'),
        ]);
    }
}
