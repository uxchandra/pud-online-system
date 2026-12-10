<?php

namespace App\Livewire\Admin;

use App\Models\PbWarehouse;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detail PB gudang: manager menyetujui (per item, qty bisa diubah) atau menolak,
 * lalu mengisi PO per item. Setiap perubahan diantrekan ke gudang lewat PbWarehouse::kirimKeGudang().
 */
class PermintaanWarehouseDetail extends Component
{
    #[Locked]
    public int $pbId;

    /** @var array<int, array{pilih: bool, qty: int|string, po: int|string}> per id item */
    public array $form = [];

    public string $catatan_manager = '';

    public function mount(PbWarehouse $pb): void
    {
        $this->pbId = $pb->id;
        $this->isiForm($pb);
    }

    private function isiForm(PbWarehouse $pb): void
    {
        $pb->load('items');
        $this->catatan_manager = (string) $pb->catatan_manager;
        $this->form = $pb->items->mapWithKeys(fn ($item) => [$item->id => [
            'pilih' => $item->status !== 'rejected',
            'qty'   => $item->qty_disetujui ?? $item->qty_diminta,
            'po'    => $item->purchase_order_id ?? '',
        ]])->all();
        $this->resetValidation();
    }

    private function pb(): PbWarehouse
    {
        return PbWarehouse::with('items')->findOrFail($this->pbId);
    }

    private function cekAkses(PbWarehouse $pb): bool
    {
        if (! PbWarehouse::bolehMengelola(Auth::user())) {
            $this->toast('error', 'Hanya manager yang dapat memproses PB.');
            return false;
        }
        if (! $pb->bisaDiubahManager()) {
            $this->toast('error', 'PB ini sudah tidak dapat diubah.');
            return false;
        }

        return true;
    }

    /**
     * Setujui PB: item yang dicentang disetujui dengan qty yang diisi, sisanya ditolak.
     */
    public function setujui(): void
    {
        $pb = $this->pb();
        if (! $this->cekAkses($pb) || $pb->status !== PbWarehouse::STATUS_MENUNGGU) {
            return;
        }

        $dipilih = collect($this->form)->filter(fn ($f) => $f['pilih']);
        if ($dipilih->isEmpty()) {
            $this->toast('error', 'Pilih minimal satu item, atau gunakan tombol Tolak PB.');
            return;
        }

        $this->validasiForm($pb, $dipilih->keys()->all());

        DB::transaction(function () use ($pb) {
            foreach ($pb->items as $item) {
                $f = $this->form[$item->id];
                $item->update($f['pilih']
                    ? ['status' => 'approved', 'qty_disetujui' => (int) $f['qty'], 'purchase_order_id' => $f['po'] ?: null]
                    : ['status' => 'rejected', 'qty_disetujui' => 0, 'purchase_order_id' => null]);
            }

            $pb->update([
                'status'          => PbWarehouse::STATUS_APPROVED,
                'catatan_manager' => trim($this->catatan_manager) ?: null,
                'approved_by'     => Auth::id(),
                'approved_at'     => now(),
            ]);
            $pb->refresh()->kirimKeGudang();
        });

        $this->isiForm($pb->fresh());
        $this->toast('success', 'PB disetujui dan dikirim ke gudang.');
    }

    public function tolak(): void
    {
        $pb = $this->pb();
        if (! $this->cekAkses($pb) || $pb->status !== PbWarehouse::STATUS_MENUNGGU) {
            return;
        }

        $this->validate(['catatan_manager' => 'required|string|max:1000'], ['catatan_manager.required' => 'Isi alasan penolakan di catatan manager.']);

        DB::transaction(function () use ($pb) {
            $pb->items()->update(['status' => 'rejected', 'qty_disetujui' => 0, 'purchase_order_id' => null]);
            $pb->update([
                'status'          => PbWarehouse::STATUS_REJECTED,
                'catatan_manager' => trim($this->catatan_manager),
                'approved_by'     => Auth::id(),
                'approved_at'     => now(),
            ]);
            $pb->refresh()->kirimKeGudang();
        });

        $this->isiForm($pb->fresh());
        $this->toast('success', 'PB ditolak.');
    }

    /**
     * Setelah disetujui: ubah qty disetujui (tidak boleh di bawah qty yang sudah diterima) & PO per item.
     */
    public function simpanPerubahan(): void
    {
        $pb = $this->pb();
        if (! $this->cekAkses($pb) || $pb->status === PbWarehouse::STATUS_MENUNGGU) {
            return;
        }

        $disetujui = $pb->items->where('status', 'approved')->pluck('id')->all();
        $this->validasiForm($pb, $disetujui);

        DB::transaction(function () use ($pb, $disetujui) {
            foreach ($pb->items->whereIn('id', $disetujui) as $item) {
                $f = $this->form[$item->id];
                $item->update(['qty_disetujui' => (int) $f['qty'], 'purchase_order_id' => $f['po'] ?: null]);
            }
            $pb->update(['catatan_manager' => trim($this->catatan_manager) ?: null]);
            $pb->refresh()->kirimKeGudang();
        });

        $this->isiForm($pb->fresh());
        $this->toast('success', 'Perubahan disimpan dan dikirim ke gudang.');
    }

    private function validasiForm(PbWarehouse $pb, array $itemIds): void
    {
        $rules = ['catatan_manager' => 'nullable|string|max:1000'];
        $messages = [];

        foreach ($pb->items->whereIn('id', $itemIds) as $item) {
            $min = max(1, $item->qty_diterima);
            $rules["form.{$item->id}.qty"] = "required|integer|min:{$min}|max:1000000";
            $rules["form.{$item->id}.po"] = 'nullable|exists:purchase_orders,id';
            $messages["form.{$item->id}.qty.min"] = $item->qty_diterima > 0
                ? "Qty tidak boleh kurang dari yang sudah diterima ({$item->qty_diterima})."
                : 'Qty minimal 1.';
            $messages["form.{$item->id}.qty.required"] = 'Qty wajib diisi.';
        }

        $this->validate($rules, $messages);
    }

    private function toast(string $type, string $message): void
    {
        $this->dispatch('pb-notif', type: $type, message: $message);
    }

    public function render()
    {
        $pb = PbWarehouse::with(['items.purchaseOrder', 'approvedBy:id,name'])->findOrFail($this->pbId);

        return view('livewire.admin.permintaan-warehouse-detail', [
            'pb'          => $pb,
            'bisaKelola'  => PbWarehouse::bolehMengelola(Auth::user()) && $pb->bisaDiubahManager(),
            // PO yang belum closed + PO yang sudah terpasang di item (meski sudah closed)
            'poOptions'   => PurchaseOrder::with('supplier.company')
                ->where('status', '!=', PurchaseOrder::STATUS_CLOSED)
                ->orWhereIn('id', $pb->items->pluck('purchase_order_id')->filter())
                ->orderByDesc('po_date')->orderByDesc('id')
                ->get(),
        ]);
    }
}
