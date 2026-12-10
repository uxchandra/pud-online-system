<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\Jenis;
use App\Models\PbDetail;
use App\Models\PbIn;
use App\Models\PoDetail;
use App\Models\PurchaseOrder;
use App\Services\PoNumberGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Buat PO dari PB yang sudah disetujui: satu PO per supplier, nomor PO otomatis per jenis.
 * Total, diskon, VAT & grand total dihitung di server.
 */
class PurchaseOrderForm extends Component
{
    #[Locked]
    public $pbId;

    // [['supplier_id', 'nama', 'jenis_id', 'diskon', 'vat', 'approvals' => [dept_id..], 'items' => [[pb_detail_id, kode, nama, stok, jumlah_pb, qty, harga]]]]
    public $grup = [];

    public function mount($pbId, $suppliers = null)
    {
        $pb = PbIn::where('status', 'approved')->findOrFail($pbId);
        $this->pbId = $pb->id;

        $filter = $suppliers !== null && $suppliers !== '' ? explode(',', (string) $suppliers) : null;

        $details = $pb->details()->where('status', 'approved')->with('barang.supplier')->get()
            ->filter(fn ($d) => $d->barang)
            ->filter(fn ($d) => $filter === null || in_array((string) ($d->barang->supplier_id ?? '0'), $filter, true));

        $jenisPo = Jenis::whereNotNull('kode_po')->where('kode_po', '!=', '')->pluck('id');

        foreach ($details->groupBy(fn ($d) => $d->barang->supplier_id ?? 0) as $supplierId => $items) {
            // Jenis default = jenis yang paling banyak barangnya (dan sudah punya Kode PO)
            $jenisDefault = $items->pluck('barang.jenis_id')->filter(fn ($id) => $jenisPo->contains($id))->countBy()->sortDesc()->keys()->first();

            $this->grup[] = [
                'supplier_id' => (int) $supplierId,
                'nama'        => $items->first()->barang->supplier->nama ?? 'Tanpa Supplier',
                'jenis_id'    => $jenisDefault ? (string) $jenisDefault : '',
                'diskon'      => 0,
                'vat'         => 11,
                'approvals'   => [],
                'items'       => $items->map(fn ($d) => [
                    'pb_detail_id' => $d->id,
                    'kode'         => $d->barang->kode,
                    'nama'         => $d->barang->nama_barang,
                    'stok'         => (int) $d->barang->stok,
                    'jumlah_pb'    => (int) $d->jumlah,
                    'qty'          => (int) $d->jumlah,
                    'harga'        => self::formatHarga($d->barang->price ?? 0),
                ])->values()->all(),
            ];
        }
    }

    /**
     * Harga di input ditampilkan format Indonesia: 25000 -> "25.000", 1166.667 -> "1.166,667"
     * (desimal asli dipertahankan supaya tidak terpotong).
     */
    public static function formatHarga($harga): string
    {
        $harga = (string) $harga;
        if ($harga === '' || !is_numeric($harga)) {
            return '0';
        }
        $desimal = str_contains($harga, '.') ? strlen(rtrim(substr(strrchr($harga, '.'), 1), '0')) : 0;

        return number_format((float) $harga, $desimal, ',', '.');
    }

    /** Kebalikan formatHarga: "25.000" -> 25000.0, "1.166,667" -> 1166.667; null bila bukan angka */
    public static function angka($nilai): ?float
    {
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }
        $nilai = str_replace(['.', ','], ['', '.'], trim((string) $nilai));

        return $nilai !== '' && is_numeric($nilai) ? (float) $nilai : null;
    }

    // Rincian nilai satu grup supplier
    public static function hitung(array $g): array
    {
        $total = collect($g['items'])->sum(fn ($it) => (float) $it['qty'] * (self::angka($it['harga']) ?? 0));
        $diskon = $total * ((float) $g['diskon'] / 100);
        $subtotal = $total - $diskon;
        $vat = $subtotal * ((float) $g['vat'] / 100);

        return ['total' => $total, 'diskon' => $diskon, 'subtotal' => $subtotal, 'vat' => $vat, 'grand' => $subtotal + $vat];
    }

    public function tambahApproval($g)
    {
        $this->grup[$g]['approvals'][] = '';
    }

    public function hapusApproval($g, $i)
    {
        unset($this->grup[$g]['approvals'][$i]);
        $this->grup[$g]['approvals'] = array_values($this->grup[$g]['approvals']);
    }

    public function simpan(PoNumberGenerator $nomor)
    {
        $this->validate([
            'grup'                  => 'required|array|min:1',
            'grup.*.supplier_id'    => 'required|integer|exists:suppliers,id',
            'grup.*.jenis_id'       => 'required|exists:jenis,id',
            'grup.*.diskon'         => 'nullable|numeric|min:0|max:100',
            'grup.*.vat'            => 'nullable|numeric|min:0|max:100',
            'grup.*.approvals.*'    => 'nullable|exists:departments,id',
            'grup.*.items.*.qty'    => 'required|integer|min:1',
            // Harga berformat "25.000", jadi dicek setelah diterjemahkan ke angka
            'grup.*.items.*.harga'  => ['required', function ($atribut, $nilai, $gagal) {
                $angka = self::angka($nilai);
                if ($angka === null) {
                    $gagal('Harga harus berupa angka.');
                } elseif ($angka < 0) {
                    $gagal('Harga tidak boleh minus.');
                }
            }],
        ], [
            'grup.*.supplier_id.exists' => 'Barang tanpa supplier tidak bisa dibuatkan PO. Atur supplier barang terlebih dahulu.',
            'grup.*.jenis_id.required'  => 'Jenis PO wajib dipilih.',
            'grup.*.items.*.qty.min'    => 'Qty minimal 1.',
        ]);

        // Qty PO tidak boleh melebihi jumlah PB
        foreach ($this->grup as $g => $grp) {
            foreach ($grp['items'] as $i => $it) {
                if ((int) $it['qty'] > (int) $it['jumlah_pb']) {
                    $this->addError("grup.$g.items.$i.qty", "Maksimal {$it['jumlah_pb']}.");
                }
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $tanpaKode = Jenis::whereIn('id', array_column($this->grup, 'jenis_id'))
            ->where(fn ($q) => $q->whereNull('kode_po')->orWhere('kode_po', ''))
            ->pluck('jenis_barang');
        if ($tanpaKode->isNotEmpty()) {
            $this->dispatch('po-notify', icon: 'error', pesan: 'Jenis ' . $tanpaKode->implode(', ') . ' belum memiliki Kode PO. Atur di menu Jenis Barang.');
            return;
        }

        DB::transaction(function () use ($nomor) {
            foreach ($this->grup as $grp) {
                $n = self::hitung($grp);
                $approvals = collect($grp['approvals'])->filter()->values()
                    ->map(fn ($dept, $i) => ['department_id' => (int) $dept, 'order' => $i + 1])->all();

                $po = PurchaseOrder::create([
                    'nomor_po'         => $nomor->generate((int) $grp['jenis_id']),
                    'supplier_id'      => $grp['supplier_id'],
                    'tanggal_po'       => now(),
                    'status'           => 'draft',
                    'created_by'       => Auth::id(),
                    'discount_percent' => (float) $grp['diskon'],
                    'vat_percent'      => (float) $grp['vat'],
                    'total_amount'     => $n['total'],
                    'discount_amount'  => $n['diskon'],
                    'subtotal_amount'  => $n['subtotal'],
                    'vat_amount'       => $n['vat'],
                    'grand_total'      => $n['grand'],
                    'approval_data'    => $approvals,
                ]);

                foreach ($grp['items'] as $it) {
                    $pbDetail = PbDetail::findOrFail($it['pb_detail_id']);
                    PoDetail::create([
                        'purchase_order_id' => $po->id,
                        'pb_detail_id'      => $pbDetail->id,
                        'barang_id'         => $pbDetail->barang_id,
                        'jumlah'            => (int) $it['qty'],
                        'jumlah_dikirim'    => 0,
                        'status'            => 'open',
                        'unit_price'        => self::angka($it['harga']),
                        'amount'            => (float) $it['qty'] * self::angka($it['harga']),
                    ]);
                }
            }
        });

        session()->flash('success', 'Purchase Order berhasil dibuat.');
        $this->redirectRoute('purchase-order.index', navigate: true);
    }

    public function render()
    {
        $gen = app(PoNumberGenerator::class);

        return view('livewire.purchase-order-form', [
            'pb'          => PbIn::with('createdBy', 'approvedBy')->findOrFail($this->pbId),
            'jenisPo'     => Jenis::whereNotNull('kode_po')->where('kode_po', '!=', '')->orderBy('jenis_barang')->get()
                ->each(fn ($j) => $j->preview_po = $gen->preview($j)),
            'departments' => Department::whereNotNull('name')->where('name', '!=', '')->whereNotNull('jabatan')->where('jabatan', '!=', '')->orderBy('nama_departemen')->get(),
        ]);
    }
}
