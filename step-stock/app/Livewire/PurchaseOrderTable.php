<?php

namespace App\Livewire;

use App\Mail\PoTerkirimMail;
use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PurchaseOrderTable extends Component
{
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'bootstrap';

    // Bisa diisi dari URL (?search=...), dipakai link di email pemberitahuan PO ke supplier
    #[Url(except: '')]
    public $search = '';
    public $perPage = 10;

    // Modal detail
    public $detailId = null;

    // Modal upload PO yang sudah ditandatangani
    public $uploadId = null;
    public $fileSigned;

    protected function messages()
    {
        return [
            'fileSigned.required' => 'Pilih file terlebih dahulu',
            'fileSigned.mimes'    => 'Format file harus PDF, JPG, JPEG, atau PNG',
            'fileSigned.max'      => 'Ukuran file maksimal 2MB',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
        $this->dispatch('po-modal', modal: 'detail', action: 'show');
    }

    public function openUpload($id)
    {
        $this->reset('fileSigned');
        $this->resetValidation();
        $this->uploadId = $id;
    }

    public function uploadSigned()
    {
        $this->validate(['fileSigned' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048']);

        $purchaseOrder = PurchaseOrder::findOrFail($this->uploadId);

        if ($purchaseOrder->status !== 'draft') {
            $this->dispatch('po-notify', icon: 'error', message: 'PO harus dalam status draft untuk dapat diupload');
            return;
        }

        $filename = 'po_signed_' . str_replace(['/', '-'], '_', $purchaseOrder->nomor_po) . '_' . time() . '.' . $this->fileSigned->getClientOriginalExtension();
        $path = $this->fileSigned->storeAs('po_signed', $filename, 'public');

        $purchaseOrder->file_po_signed = $path;
        $purchaseOrder->status = 'sent';
        $purchaseOrder->save();

        $this->reset('fileSigned', 'uploadId');
        $this->dispatch('po-modal', modal: 'upload', action: 'hide');
        $this->dispatch('po-notify', ...$this->kirimEmailSupplier($purchaseOrder));
    }

    // Kirim pemberitahuan PO baru ke email supplier; gagal kirim tidak membatalkan upload
    private function kirimEmailSupplier(PurchaseOrder $purchaseOrder): array
    {
        $email = trim((string) $purchaseOrder->supplier?->email);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['icon' => 'warning', 'message' => 'Dokumen PO berhasil diupload, tetapi email supplier belum diisi/tidak valid sehingga pemberitahuan tidak terkirim'];
        }

        try {
            Mail::to($email)->cc(config('mail.po_cc', []))->send(new PoTerkirimMail($purchaseOrder));
        } catch (\Throwable $e) {
            Log::error('Gagal kirim email PO ' . $purchaseOrder->nomor_po . ' ke ' . $email . ': ' . $e->getMessage());

            return ['icon' => 'warning', 'message' => 'Dokumen PO berhasil diupload, tetapi email ke supplier gagal dikirim'];
        }

        return ['icon' => 'success', 'message' => 'Dokumen PO berhasil diupload dan pemberitahuan dikirim ke ' . $email];
    }

    public function render()
    {
        $user = Auth::user();
        $isSupplier = $user->role->role === 'supplier';

        $query = PurchaseOrder::query()
            ->with(['supplier:id,nama'])
            ->leftJoin('po_detail', 'purchase_orders.id', '=', 'po_detail.purchase_order_id')
            ->leftJoin('pb_detail', 'po_detail.pb_detail_id', '=', 'pb_detail.id')
            ->leftJoin('pb_in', 'pb_detail.pb_in_id', '=', 'pb_in.id')
            ->select(
                'purchase_orders.id',
                'purchase_orders.nomor_po',
                'purchase_orders.tanggal_po',
                'purchase_orders.supplier_id',
                'purchase_orders.status',
                'pb_in.nomor_pb'
            )
            ->selectRaw('COUNT(DISTINCT po_detail.barang_id) as details_count')
            ->groupBy('purchase_orders.id', 'purchase_orders.nomor_po', 'purchase_orders.tanggal_po',
                'purchase_orders.supplier_id', 'purchase_orders.status', 'pb_in.nomor_pb');

        // Supplier hanya melihat PO miliknya yang sudah dikirim
        if ($isSupplier) {
            $query->where('purchase_orders.supplier_id', $user->supplier_id)
                ->whereIn('purchase_orders.status', ['sent', 'open', 'partial']);
        } else {
            $query->whereIn('purchase_orders.status', ['draft', 'sent', 'open', 'partial', 'completed']);
        }

        if ($this->search !== '') {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('purchase_orders.nomor_po', 'like', "%{$search}%")
                    ->orWhere('purchase_orders.tanggal_po', 'like', "%{$search}%")
                    ->orWhere('purchase_orders.status', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($s) => $s->where('nama', 'like', "%{$search}%"));
            });
        }

        $purchaseOrders = $query->orderByRaw("FIELD(purchase_orders.status, 'draft') DESC")
            ->orderBy('purchase_orders.tanggal_po', 'desc')
            ->paginate($this->perPage);

        $detailPo = $this->detailId
            ? PurchaseOrder::with(['supplier', 'details.barang', 'details.pbDetail', 'createdBy'])->find($this->detailId)
            : null;

        return view('livewire.purchase-order-table', [
            'purchaseOrders' => $purchaseOrders,
            'detailPo'       => $detailPo,
            'isSupplier'     => $isSupplier,
        ]);
    }
}
