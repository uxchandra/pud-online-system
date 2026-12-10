<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\ImportPembayaran;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Menu Invoice (finance): daftar invoice yang disubmit supplier, catat pembayaran satuan atau lewat import Excel.
 * Tidak ada langkah verifikasi; dokumen fisik dicek manual di luar sistem.
 */
class InvoiceList extends Component
{
    use WithFileUploads, WithPagination;

    public const TAB = [
        'unpaid' => 'Unpaid',
        'paid'   => 'Paid',
        'all'    => 'All',
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'unpaid')]
    public string $tab = 'unpaid';

    #[Url(as: 'per_page', except: '20')]
    public string $perPage = '20';

    public ?int $detailId = null;

    // Catat pembayaran satuan
    public ?int $bayarId = null;

    public string $tanggalBayar = '';

    public string $jumlahBayar = '';

    public $buktiBayar = null;

    // Batalkan pembayaran
    public ?int $batalId = null;

    public string $alasanBatal = '';

    // Import pembayaran
    public bool $importBuka = false;

    public $fileImport = null;

    public ?string $importError = null;

    /** @var array<int, array<string, mixed>> hasil pencocokan per baris file */
    public array $hasilImport = [];

    /** @var array<int> nomor baris yang dipilih untuk disimpan */
    public array $pilihImport = [];

    public function mount(): void
    {
        abort_unless(Invoice::bolehDikelolaOleh(auth()->user()), 403);
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TAB) ? $tab : 'unpaid';
        $this->resetPage();
    }

    public function lihat(int $id): void
    {
        $this->detailId = $id;
    }

    public function tutup(): void
    {
        $this->reset('detailId');
    }

    /* ---------- Pembayaran satuan ---------- */

    public function bukaBayar(int $id): void
    {
        $this->resetValidation();
        $this->reset('buktiBayar', 'detailId');
        $this->bayarId = $id;
        $this->tanggalBayar = now()->toDateString();
        $this->jumlahBayar = (string) (float) Invoice::findOrFail($id)->grand_total;
    }

    public function tutupBayar(): void
    {
        $this->reset('bayarId', 'tanggalBayar', 'jumlahBayar', 'buktiBayar');
        $this->resetValidation();
    }

    public function simpanBayar(): void
    {
        abort_unless(Invoice::bolehDikelolaOleh(auth()->user()), 403);

        $this->validate([
            'tanggalBayar' => 'required|date_format:Y-m-d|before_or_equal:today',
            'jumlahBayar'  => 'required|numeric|min:1',
            'buktiBayar'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'tanggalBayar.before_or_equal' => 'Tanggal bayar tidak boleh lebih dari hari ini.',
            'buktiBayar.mimes' => 'File harus PDF/JPG/PNG.',
            'buktiBayar.max' => 'Ukuran file maks. 5 MB.',
        ]);

        // Disimpan di disk privat, dibuka lewat route
        $path = $this->buktiBayar?->store("invoice-payments/{$this->bayarId}", 'local');

        $berhasil = DB::transaction(fn () => $this->tandaiDibayar($this->bayarId, $this->tanggalBayar, (float) $this->jumlahBayar, $path));

        $this->tutupBayar();
        $this->dispatch('toast',
            type: $berhasil ? 'success' : 'error',
            message: $berhasil ? 'Pembayaran dicatat.' : 'Invoice ini sudah tidak menunggu pembayaran.');
    }

    // Dipanggil di dalam transaksi
    private function tandaiDibayar(int $id, string $tanggal, float $jumlah, ?string $bukti): bool
    {
        $invoice = Invoice::lockForUpdate()->findOrFail($id);
        if (! $invoice->bisaDibayar()) {
            return false;
        }

        return $invoice->update([
            'status'             => Invoice::STATUS_PAID,
            'paid_at'            => $tanggal,
            'paid_amount'        => $jumlah,
            'payment_proof_path' => $bukti,
            'paid_by'            => auth()->id(),
        ]);
    }

    /* ---------- Batalkan pembayaran ---------- */

    public function bukaBatal(int $id): void
    {
        $this->resetValidation();
        $this->reset('alasanBatal', 'detailId');
        $this->batalId = $id;
    }

    public function tutupBatal(): void
    {
        $this->reset('batalId', 'alasanBatal');
        $this->resetValidation();
    }

    public function simpanBatal(): void
    {
        abort_unless(Invoice::bolehDikelolaOleh(auth()->user()), 403);

        $data = $this->validate(
            ['alasanBatal' => 'required|string|max:1000'],
            ['alasanBatal.required' => 'Tulis alasan pembatalan.']
        );

        $berhasil = DB::transaction(fn () => Invoice::lockForUpdate()->findOrFail($this->batalId)
            ->batalkanPembayaran($data['alasanBatal'], auth()->id()));

        $this->tutupBatal();
        $this->dispatch('toast',
            type: $berhasil ? 'success' : 'error',
            message: $berhasil ? 'Pembayaran dibatalkan, invoice kembali Unpaid.' : 'Invoice ini sudah tidak berstatus Paid.');
    }

    /* ---------- Import pembayaran ---------- */

    public function bukaImport(): void
    {
        $this->resetValidation();
        $this->reset('fileImport', 'importError', 'hasilImport', 'pilihImport');
        $this->importBuka = true;
    }

    public function tutupImport(): void
    {
        $this->reset('importBuka', 'fileImport', 'importError', 'hasilImport', 'pilihImport');
        $this->resetValidation();
    }

    // File dipilih: langsung dibaca & dicocokkan
    public function updatedFileImport(): void
    {
        $this->reset('importError', 'hasilImport', 'pilihImport');
        $this->validate(
            ['fileImport' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120'],
            ['fileImport.mimes' => 'File harus Excel (.xlsx/.xls) atau CSV.', 'fileImport.max' => 'Ukuran file maks. 5 MB.']
        );

        $hasil = app(ImportPembayaran::class)->baca($this->fileImport->getRealPath(), $this->fileImport->getClientOriginalExtension());
        $this->importError = $hasil['error'];
        $this->hasilImport = $hasil['baris'];
        // Baris yang cocok langsung dipilih; yang jumlahnya beda dipilih manual
        $this->pilihImport = collect($hasil['baris'])->where('status', 'ok')->pluck('baris')->all();
    }

    public function simpanImport(): void
    {
        abort_unless(Invoice::bolehDikelolaOleh(auth()->user()), 403);

        $baris = collect($this->hasilImport)
            ->whereIn('baris', array_map('intval', $this->pilihImport))
            ->whereIn('status', ['ok', 'warning']);

        if ($baris->isEmpty()) {
            $this->importError = 'Pilih minimal satu baris untuk disimpan.';
            return;
        }

        $tersimpan = DB::transaction(fn () => $baris
            ->filter(fn ($r) => $this->tandaiDibayar((int) $r['invoice_id'], $r['tanggal'], (float) $r['jumlah'], null))
            ->count());

        $dilewati = $baris->count() - $tersimpan;
        $this->tutupImport();
        $this->dispatch('toast',
            type: $dilewati ? 'warning' : 'success',
            message: "{$tersimpan} pembayaran dicatat." . ($dilewati ? " {$dilewati} dilewati karena statusnya sudah berubah." : ''));
    }

    public function render()
    {
        $search = trim($this->search);
        $perPage = (int) $this->perPage;
        $tab = array_key_exists($this->tab, self::TAB) ? $this->tab : 'unpaid';

        $dasar = fn () => Invoice::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('invoice_number', 'like', "%{$search}%")
                ->orWhereHas('purchaseOrders', fn ($q) => $q->where('po_number', 'like', "%{$search}%"))
                ->orWhereHas('ticket.company', fn ($q) => $q->where('name', 'like', "%{$search}%"))));

        $saring = fn ($q, string $tab) => match ($tab) {
            'unpaid' => $q->belumDibayar(),
            'paid'   => $q->where('status', Invoice::STATUS_PAID),
            default  => $q,
        };

        $jumlah = collect(self::TAB)->map(fn ($label, $t) => $saring($dasar(), $t)->count());

        $invoices = $saring($dasar(), $tab)
            ->with('ticket.company', 'purchaseOrders:id,po_number', 'deliveries:id,invoice_id,nomor_sj')
            // Unpaid: terlama dulu (antrean bayar). Paid/All: terbaru dulu.
            ->when($tab === 'unpaid', fn ($q) => $q->orderBy('id'), fn ($q) => $q->orderByDesc('id'))
            ->paginate(in_array($perPage, Controller::PER_PAGE_OPTIONS, true) ? $perPage : 20);

        return view('livewire.admin.invoice-list', [
            'tabAktif' => $tab,
            'jumlah'   => $jumlah,
            'invoices' => $invoices,
            'detail'   => $this->detailId
                ? Invoice::with('ticket.company', 'purchaseOrders', 'deliveries.po', 'deliveries.items.poItem', 'corrections.user', 'paidBy:id,name')->find($this->detailId)
                : null,
            'bayar'    => $this->bayarId ? Invoice::with('ticket.company')->find($this->bayarId) : null,
            'batal'    => $this->batalId ? Invoice::with('ticket.company')->find($this->batalId) : null,
        ]);
    }
}
