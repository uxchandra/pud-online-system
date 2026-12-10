<?php

namespace App\Livewire\Admin;

use App\Http\Controllers\PurchaseOrderController;
use App\Models\PbWarehouseItem;
use App\Models\Department;
use App\Models\Kategori;
use App\Models\PoWarehouse;
use App\Models\PoWarehouseItem;
use App\Models\Role;
use App\Services\PoNumberGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Langkah 2 buat PO warehouse (setara purchase-order/create di step-stock): satu PO per supplier,
 * nomor PO otomatis per kode jenis, total/diskon/VAT dihitung di server. PO tersimpan sebagai draft
 * lalu dicetak untuk ditandatangani.
 */
class PoWarehouseForm extends Component
{
    // [['supplier_gudang', 'supplier_id', 'kode_po', 'department_id', 'diskon', 'vat', 'catatan',
    //   'items' => [[pb_item_id, nomor_pb, kode, nama, satuan, maks, qty, harga]]]]
    public array $grup = [];

    /** PB asal item (untuk tombol kembali ke pemilihan item PB tersebut) */
    public ?int $pbId = null;

    public function mount(string $items = ''): void
    {
        $ids = array_filter(array_map('intval', explode(',', $items)));
        $pbItems = PbWarehouseItem::siapPo()->with('pb:id,nomor_pb,departemen')->whereIn('id', $ids)->get();

        if ($pbItems->isEmpty()) {
            session()->flash('error', 'Item yang dipilih sudah tidak tersedia untuk dibuatkan PO.');
            $this->redirectRoute('admin.po-warehouse.select', navigate: true);
            return;
        }

        $pbIds = $pbItems->pluck('pb_warehouse_id')->unique();
        $this->pbId = $pbIds->count() === 1 ? (int) $pbIds->first() : null;

        // Category otomatis dari Data Master > Category: dicocokkan dengan kode PO jenis barang dari gudang,
        // atau (bila gudang belum mengisi kode PO) dengan nama jenis barangnya, terhadap kode maupun nama category.
        // Tidak cocok -> kode_po kosong, PO tidak bisa dibuat sampai category ditambahkan.
        $kategori = Kategori::get(['nama', 'kode_po']);
        $peta = $kategori->mapWithKeys(fn ($k) => [Str::upper(trim($k->nama)) => $k->kode_po])
            ->merge($kategori->mapWithKeys(fn ($k) => [Str::upper(trim($k->kode_po)) => $k->kode_po]));
        $kodePoItem = fn (PbWarehouseItem $i) => $peta[Str::upper(trim((string) $i->kode_po))]
            ?? $peta[Str::upper(trim((string) $i->jenis_barang))]
            ?? '';

        // "Checked by" otomatis dari departemen pemohon PB (kode gudang = departments.name di SIS)
        $kodeDept = $pbItems->pluck('pb.departemen')->filter()->unique();
        $dept = $kodeDept->count() === 1
            ? Department::where('is_active', true)->where('name', $kodeDept->first())
                ->whereNotNull('nama_pejabat')->where('nama_pejabat', '!=', '')->first()
            : null;

        $suppliers = PurchaseOrderController::supplierOptions();

        // Satu PO per supplier per category (nomor PO memakai satu kode category)
        $kelompok = $pbItems->groupBy(fn ($i) => ($i->supplier_gudang ?: '') . '|' . $kodePoItem($i));

        foreach ($kelompok as $kunci => $grupItems) {
            [$supplierGudang, $kodePo] = explode('|', $kunci, 2);
            $this->grup[] = [
                'supplier_gudang'     => $supplierGudang ?: 'Tanpa Supplier',
                'supplier_id'         => (string) ($this->cocokkanSupplier($supplierGudang, $suppliers) ?? ''),
                'kode_po'             => $kodePo,
                // Untuk info bila category belum terdaftar: jenis barang & kode PO menurut gudang
                'jenis_barang'        => $grupItems->pluck('jenis_barang')->filter()->unique()->implode(', '),
                'kode_po_gudang'      => $grupItems->pluck('kode_po')->filter()->unique()->implode(', '),
                'department_id'       => (string) ($dept?->id ?? ''),
                'diskon'          => 0,
                'vat'             => 11,
                'catatan'         => '',
                'items'           => $grupItems->map(fn (PbWarehouseItem $i) => [
                    'pb_item_id' => $i->id,
                    'nomor_pb'   => $i->pb->nomor_pb,
                    'kode'       => $i->kode_barang,
                    'nama'       => $i->nama_barang,
                    'satuan'     => $i->satuan,
                    'maks'       => (int) $i->qty_disetujui,
                    'qty'        => (int) $i->qty_disetujui,
                    'harga'      => self::formatHarga($i->harga_gudang ?? 0),
                ])->values()->all(),
            ];
        }
    }

    /**
     * Cari akun supplier SIS yang namanya sama dengan supplier di gudang (abaikan PT/CV & tanda baca).
     */
    private function cocokkanSupplier(string $nama, $suppliers): ?int
    {
        $normal = fn ($s) => trim(preg_replace('/\s+/', ' ', preg_replace('/\b(PT|CV|UD|TBK|PD)\b|[^A-Z0-9 ]/', ' ', Str::upper((string) $s))));
        $target = $normal($nama);
        if ($target === '') {
            return null;
        }

        $kandidat = $suppliers->map(fn ($u) => ['id' => $u->id, 'nama' => $normal($u->company->name ?? $u->name)]);

        return $kandidat->firstWhere('nama', $target)['id']
            ?? $kandidat->first(fn ($k) => $k['nama'] !== '' && (str_contains($k['nama'], $target) || str_contains($target, $k['nama'])))['id']
            ?? null;
    }

    /**
     * Harga di input berformat Indonesia: 25000 -> "25.000", 1166.667 -> "1.166,667".
     */
    public static function formatHarga($harga): string
    {
        $harga = (string) $harga;
        if ($harga === '' || ! is_numeric($harga)) {
            return '0';
        }
        $desimal = str_contains($harga, '.') ? strlen(rtrim(substr(strrchr($harga, '.'), 1), '0')) : 0;

        return number_format((float) $harga, $desimal, ',', '.');
    }

    /** Kebalikan formatHarga: "25.000" -> 25000.0; null bila bukan angka */
    public static function angka($nilai): ?float
    {
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }
        $nilai = str_replace(['.', ','], ['', '.'], trim((string) $nilai));

        return $nilai !== '' && is_numeric($nilai) ? (float) $nilai : null;
    }

    public static function hitung(array $g): array
    {
        $total = collect($g['items'])->sum(fn ($it) => (float) $it['qty'] * (self::angka($it['harga']) ?? 0));
        $diskon = $total * ((float) $g['diskon'] / 100);
        $subtotal = $total - $diskon;
        $vat = $subtotal * ((float) $g['vat'] / 100);

        return ['total' => $total, 'diskon' => $diskon, 'subtotal' => $subtotal, 'vat' => $vat, 'grand' => $subtotal + $vat];
    }

    public function hapusItem(int $g, int $i): void
    {
        unset($this->grup[$g]['items'][$i]);
        $this->grup[$g]['items'] = array_values($this->grup[$g]['items']);

        if (! $this->grup[$g]['items']) {
            unset($this->grup[$g]);
            $this->grup = array_values($this->grup);
        }
        $this->resetValidation();
    }

    public function simpan(PoNumberGenerator $nomor): void
    {
        $this->validate([
            'grup'                 => 'required|array|min:1',
            'grup.*.supplier_id'   => ['required', Rule::exists('users', 'id')->whereIn('role_id', Role::where('name', 'supplier')->pluck('id'))],
            'grup.*.kode_po'       => 'required|exists:kategori,kode_po',
            'grup.*.department_id' => 'nullable|exists:departments,id',
            'grup.*.diskon'        => 'nullable|numeric|min:0|max:100',
            'grup.*.vat'           => 'nullable|numeric|min:0|max:100',
            'grup.*.catatan'       => 'nullable|string|max:500',
            'grup.*.items'         => 'required|array|min:1',
            'grup.*.items.*.qty'   => 'required|integer|min:1',
            'grup.*.items.*.harga' => ['required', function ($atribut, $nilai, $gagal) {
                $angka = self::angka($nilai);
                if ($angka === null) {
                    $gagal('Price must be a number.');
                } elseif ($angka < 0) {
                    $gagal('Price cannot be negative.');
                }
            }],
        ], [
            'grup.*.supplier_id.required' => 'Select the supplier account.',
            'grup.*.supplier_id.exists'   => 'Select the supplier account.',
            'grup.*.kode_po.required'     => 'Category item belum terdaftar di Data Master > Category.',
            'grup.*.items.*.qty.min'      => 'Min. 1.',
        ]);

        foreach ($this->grup as $g => $grp) {
            foreach ($grp['items'] as $i => $it) {
                if ((int) $it['qty'] > (int) $it['maks']) {
                    $this->addError("grup.$g.items.$i.qty", "Max. {$it['maks']}.");
                }
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $dibuat = DB::transaction(function () use ($nomor) {
            // Item bisa saja sudah dibuatkan PO oleh user lain sejak halaman dibuka
            $ids = collect($this->grup)->flatMap(fn ($g) => array_column($g['items'], 'pb_item_id'));
            $tersedia = PbWarehouseItem::siapPo()->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            if ($tersedia->count() !== $ids->count()) {
                return null;
            }

            $dibuat = [];
            foreach ($this->grup as $grp) {
                $n = self::hitung($grp);
                $po = PoWarehouse::create([
                    'nomor_po'         => $nomor->generate($grp['kode_po']),
                    'kode_po'          => $grp['kode_po'],
                    'supplier_id'      => (int) $grp['supplier_id'],
                    'tanggal_po'       => now()->toDateString(),
                    'discount_percent' => (float) $grp['diskon'],
                    'vat_percent'      => (float) $grp['vat'],
                    'total_amount'     => $n['total'],
                    'discount_amount'  => $n['diskon'],
                    'subtotal_amount'  => $n['subtotal'],
                    'vat_amount'       => $n['vat'],
                    'grand_total'      => $n['grand'],
                    'catatan'          => trim($grp['catatan']) ?: null,
                    'department_id'    => $grp['department_id'] ?: null,
                    'status'           => PoWarehouse::STATUS_DRAFT,
                    'created_by'       => Auth::id(),
                ]);

                foreach ($grp['items'] as $it) {
                    $harga = self::angka($it['harga']);
                    PoWarehouseItem::create([
                        'po_warehouse_id'      => $po->id,
                        'pb_warehouse_item_id' => $it['pb_item_id'],
                        'kode_barang'          => $it['kode'],
                        'nama_barang'          => $it['nama'],
                        'satuan'               => $it['satuan'],
                        'qty'                  => (int) $it['qty'],
                        'unit_price'           => $harga,
                        'amount'               => (int) $it['qty'] * $harga,
                    ]);
                }
                $dibuat[] = $po->id;
            }

            return $dibuat;
        });

        if ($dibuat === null) {
            $this->dispatch('po-notif', type: 'error', message: 'Some items already have a PO. Please select the items again.');
            return;
        }

        // Halaman daftar menampilkan tombol cetak untuk PO yang baru dibuat
        session()->flash('po_dibuat', $dibuat);
        $this->redirectRoute('admin.po-warehouse.index', navigate: true);
    }

    public function render()
    {
        $gen = app(PoNumberGenerator::class);

        return view('livewire.admin.po-warehouse-form', [
            'jenisPo'         => Kategori::orderBy('nama')->get()->each(fn ($j) => $j->preview = $gen->preview($j->kode_po)),
            'supplierOptions' => PurchaseOrderController::supplierOptions()
                ->map(fn ($u) => ['id' => $u->id, 'label' => $u->company->name ?? $u->name])->values()->all(),
        ]);
    }
}
