<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PoWarehouseTerkirimMail;
use App\Models\Delivery;
use App\Models\PbWarehouse;
use App\Models\PoWarehouse;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Daftar PO warehouse. PO draft dicetak & ditandatangani, lalu file bertanda tangan diupload:
 * saat itu PO didaftarkan ke PO List (supaya supplier bisa menagih) dan No PO dikirim ke gudang.
 */
class PoWarehouseList extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** Tab tahap PO: all | draft | open | delivery | invoice | completed | cancelled */
    #[Url(except: 'all')]
    public string $tab = 'all';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public ?int $detailId = null;

    public ?int $uploadId = null;

    public $fileSigned = null;

    /** @var array<int> PO yang baru dibuat (dari form), ditampilkan dengan tombol cetak */
    public array $baruDibuat = [];

    public function mount(): void
    {
        $this->baruDibuat = (array) session('po_dibuat', []);
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, PoWarehouse::TAHAP) ? $tab : 'all';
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

    public function bukaUpload(int $id): void
    {
        $this->resetValidation();
        $this->reset('fileSigned');
        $this->uploadId = $id;
    }

    public function tutupUpload(): void
    {
        $this->reset('uploadId', 'fileSigned');
        $this->resetValidation();
    }

    public function uploadSigned(): void
    {
        $this->validate(
            ['fileSigned' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'],
            ['fileSigned.required' => 'Select the signed PO file.', 'fileSigned.mimes' => 'File must be PDF/JPG/PNG.', 'fileSigned.max' => 'Max. file size is 5 MB.']
        );

        $po = PoWarehouse::with('items.pbItem.pb')->findOrFail($this->uploadId);
        if ($po->status !== PoWarehouse::STATUS_DRAFT) {
            $this->notif('error', 'Only draft POs can be uploaded.');
            return;
        }

        // Disimpan di disk privat, dibuka lewat route (aman di shared hosting)
        $path = $this->fileSigned->storeAs(
            "po-warehouse/{$po->id}",
            'po_signed_' . preg_replace('/[^A-Za-z0-9]+/', '_', $po->nomor_po) . '_' . time() . '.' . $this->fileSigned->getClientOriginalExtension(),
            'local'
        );

        DB::transaction(function () use ($po, $path) {
            // Daftarkan ke PO List supaya muncul di akun supplier & bisa ditagih
            $registry = PurchaseOrder::firstOrCreate(['po_number' => $po->nomor_po], [
                'po_date'     => $po->tanggal_po,
                'supplier_id' => $po->supplier_id,
                'notes'       => 'PO Warehouse',
                'status'      => PurchaseOrder::STATUS_OPEN,
            ]);

            $po->update(['status' => PoWarehouse::STATUS_SENT, 'file_signed' => $path, 'purchase_order_id' => $registry->id]);

            // No PO dipasang ke item PB lalu dikirim ke gudang (kolom no_po di step-stock)
            foreach ($po->items as $item) {
                $item->pbItem->update(['purchase_order_id' => $registry->id]);
            }
            $po->items->pluck('pbItem.pb')->unique('id')->each(fn (PbWarehouse $pb) => $pb->refresh()->kirimKeGudang());
        });

        $this->tutupUpload();
        [$type, $email] = $this->kirimEmailSupplier($po->refresh());
        $this->notif($type, "PO {$po->nomor_po} signed. It is now listed in PO List and the PO number was sent to the warehouse. {$email}");
    }

    /**
     * Pemberitahuan PO baru ke email supplier (email company, atau email akun supplier).
     * Gagal kirim tidak membatalkan upload, hanya dilaporkan.
     */
    private function kirimEmailSupplier(PoWarehouse $po): array
    {
        $po->loadMissing('supplier.company');
        $email = trim((string) ($po->supplier?->company?->email ?: $po->supplier?->email));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['warning', 'Supplier email is empty/invalid, so no email was sent.'];
        }

        try {
            Mail::to($email)->cc(config('mail.po_cc', []))->send(new PoWarehouseTerkirimMail($po));
        } catch (\Throwable $e) {
            Log::error('Gagal kirim email PO ' . $po->nomor_po . ' ke ' . $email . ': ' . $e->getMessage());

            return ['warning', "Email to the supplier ({$email}) failed to send."];
        }

        return ['success', "Notification email sent to {$email}."];
    }

    public function batalkan(int $id): void
    {
        $po = PoWarehouse::findOrFail($id);
        if ($po->status !== PoWarehouse::STATUS_DRAFT) {
            $this->notif('error', 'Only draft POs can be cancelled.');
            return;
        }

        $po->update(['status' => PoWarehouse::STATUS_CANCELLED]);
        $this->notif('success', "PO {$po->nomor_po} cancelled. Its items can be selected for a new PO.");
    }

    private function notif(string $type, string $message): void
    {
        $this->dispatch('po-notif', type: $type, message: $message);
    }

    public function render()
    {
        $search = trim($this->search);
        $perPage = (int) $this->perPage;

        $tab = array_key_exists($this->tab, PoWarehouse::TAHAP) ? $this->tab : 'all';

        // Query dasar (pencarian) dipakai untuk daftar maupun angka di setiap tab
        $dasar = fn () => PoWarehouse::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nomor_po', 'like', "%{$search}%")
                ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%")))));

        $jumlah = collect(PoWarehouse::TAHAP)->map(fn ($label, $tahap) => $dasar()->tahap($tahap)->count());
        $jumlah['all'] = $dasar()->count();

        $pos = $dasar()
            ->with([
                'supplier.company',
                'createdBy:id,name',
                'purchaseOrder:id,status',
                // SJ & invoice untuk kolom progres pengiriman dan tagihan
                'deliveries' => fn ($q) => $q->where('status', '!=', Delivery::STATUS_CANCELLED)->orderBy('id'),
                'deliveries.items:id,delivery_id,qty_kirim,qty_terima',
                'deliveries.invoice:id,ticket_id,invoice_number,status,paid_at',
                'deliveries.invoice.ticket:id,status',
            ])
            ->withCount('items')
            ->withSum('items as qty_po', 'qty')
            ->when($tab !== 'all', fn ($q) => $q->tahap($tab))
            ->orderByRaw("status = 'draft' desc")
            ->orderByDesc('id')
            ->paginate(in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20);

        // Tahap tiap PO di halaman ini (untuk stepper di tab All)
        $tahapPo = [];
        if ($tab === 'all' && $pos->isNotEmpty()) {
            foreach (array_keys(PoWarehouse::TAHAP) as $tahap) {
                foreach (PoWarehouse::tahap($tahap)->whereIn('id', $pos->pluck('id'))->pluck('id') as $id) {
                    $tahapPo[$id] = $tahap;
                }
            }
        }

        // Modal detail: info, item & progres terima, surat jalan, invoice & pembayaran
        $detail = $this->detailId ? PoWarehouse::with([
            'supplier.company', 'department', 'createdBy:id,name', 'purchaseOrder:id,status',
            'items.pbItem.pb:id,nomor_pb', 'items.deliveryItems.delivery:id,status',
            'deliveries' => fn ($q) => $q->orderBy('id'),
            'deliveries.items:id,delivery_id,qty_kirim,qty_terima',
            'deliveries.invoice.ticket:id,status',
        ])->find($this->detailId) : null;

        return view('livewire.admin.po-warehouse-list', [
            'detail'     => $detail,
            'detailTahap' => $detail?->tahapSekarang(),
            'detailInvoice' => $detail?->deliveries->pluck('invoice')->filter()->unique('id')->values(),
            'tabAktif'   => $tab,
            'jumlah'     => $jumlah,
            'tahapPo'    => $tahapPo,
            'pos'        => $pos,
            'uploadPo'   => $this->uploadId ? PoWarehouse::find($this->uploadId) : null,
            'poBaru'     => $this->baruDibuat ? PoWarehouse::whereIn('id', $this->baruDibuat)->get() : collect(),
        ]);
    }
}
