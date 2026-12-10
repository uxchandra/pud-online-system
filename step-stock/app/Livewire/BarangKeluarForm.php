<?php

namespace App\Livewire;

use App\Models\Barang;
use App\Models\Order;
use App\Services\BarangKeluarService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use RuntimeException;

/**
 * Form barang keluar. Dua mode:
 * - scan permintaan (orderId terisi): barang yang discan harus sesuai item permintaan yang disetujui,
 *   item boleh ditolak dengan alasan; hasilnya order menjadi Ready.
 * - manual (tanpa permintaan): wajib catatan.
 *
 * Daftar barang yang discan dikelola di browser (Alpine) supaya scan/hapus/ubah jumlah tidak menunggu server
 * dan jumlah terikat ke barangnya (bukan ke posisi baris). Server dipakai untuk mencari kode/barang (mode manual),
 * reject item, dan simpan(); semua aturan dicek ulang di BarangKeluarService saat simpan.
 */
class BarangKeluarForm extends Component
{
    public const ALASAN_TOLAK = [
        'Stok tidak tersedia', 'Barang rusak/cacat', 'Barang tidak ditemukan',
        'Expired/kadaluarsa', 'Lokasi barang tidak diketahui',
    ];

    #[Locked]
    public $orderId = null;

    public $tanggal_keluar;
    public $catatan = '';

    // [['id' => barang_id, 'qty' => n], ...] — diisi dari browser saat simpan
    public $items = [];

    // Item permintaan yang ditolak: [order_item_id => alasan]
    public $ditolak = [];

    // Form tolak item
    public $tolakItemId = null;
    public $tolakAlasan = '';
    public $tolakAlasanLain = '';

    public function mount($orderId = null)
    {
        $this->orderId = $orderId;
        $this->tanggal_keluar = now()->toDateString();
    }

    private function order(): ?Order
    {
        return $this->orderId ? Order::with('orderItems.barang')->find($this->orderId) : null;
    }

    // Data barang untuk kartu "Barang Di-scan" di browser
    public static function dataBarang(Barang $b): array
    {
        return [
            'id'      => $b->id,
            'kode'    => $b->kode,
            'nama'    => $b->nama_barang,
            'stok'    => (int) $b->stok,
            'uom'     => $b->uom,
            'address' => $b->address,
        ];
    }

    // Mode manual: scan / ketik kode lalu Enter (tanpa render ulang komponen)
    #[Renderless]
    public function cariKode($kode)
    {
        $kode = trim((string) $kode);
        $barang = $kode === '' ? null : Barang::where('kode', $kode)->first();

        return $barang ? self::dataBarang($barang) : null;
    }

    // Mode manual: sumber data Select2
    #[Renderless]
    public function cariBarang($q = '')
    {
        $q = trim((string) $q);

        return Barang::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_barang', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")))
            ->orderBy('nama_barang')
            ->limit(30)
            ->get()
            ->map(fn ($b) => self::dataBarang($b) + ['text' => "{$b->nama_barang} - {$b->kode} (Stok: {$b->stok})"])
            ->all();
    }

    public function bukaTolak($orderItemId)
    {
        $this->tolakItemId = $orderItemId;
        $this->reset('tolakAlasan', 'tolakAlasanLain');
        $this->resetErrorBag();
    }

    public function tolakItem()
    {
        $alasan = $this->tolakAlasan === 'Lainnya' ? trim($this->tolakAlasanLain) : $this->tolakAlasan;
        if ($alasan === '') {
            $this->addError('tolakAlasan', 'Pilih atau tulis alasan penolakan!');
            return;
        }

        $item = $this->order()?->orderItems->firstWhere('id', (int) $this->tolakItemId);
        if ($item) {
            $this->ditolak[$item->id] = mb_substr($alasan, 0, 255);
        }

        $this->reset('tolakItemId', 'tolakAlasan', 'tolakAlasanLain');
        // Browser mengeluarkan barang yang ditolak dari daftar scan
        $this->dispatch('barang-keluar-ditolak', barangId: $item?->barang_id);
    }

    public function batalTolak($orderItemId)
    {
        unset($this->ditolak[$orderItemId]);
    }

    public function simpan(BarangKeluarService $service)
    {
        $order = $this->order();
        $this->items = array_values((array) $this->items);

        $this->validate([
            'tanggal_keluar' => 'required|date',
            'catatan'        => $order ? 'nullable' : 'required|string|max:255',
            'items.*.id'     => 'required|integer',
            'items.*.qty'    => 'required|integer|min:1',
        ], [
            'catatan.required'     => 'Catatan wajib diisi untuk barang keluar tanpa permintaan.',
            'items.*.qty.required' => 'Jumlah wajib diisi.',
            'items.*.qty.integer'  => 'Jumlah harus angka.',
            'items.*.qty.min'      => 'Jumlah minimal 1.',
        ]);

        if (!$this->items && !($order && $this->ditolak)) {
            $this->dispatch('keranjang-notify', icon: 'warning', pesan: $order
                ? 'Tambahkan minimal satu barang atau reject minimal satu item!'
                : 'Tambahkan minimal satu barang!');
            return;
        }

        // [barang_id => qty]; barang yang sama dijumlahkan
        $items = [];
        foreach ($this->items as $it) {
            $items[(int) $it['id']] = ($items[(int) $it['id']] ?? 0) + (int) $it['qty'];
        }

        try {
            if ($order) {
                $service->prosesScanOrder($order, $this->tanggal_keluar, $items, $this->ditolak, Auth::id());
                session()->flash('success', 'Barang berhasil di-scan dan data telah disimpan.');
                $this->redirectRoute('orders.index', navigate: true);
            } else {
                $service->simpanManual($this->tanggal_keluar, $items, trim($this->catatan), Auth::id());
                session()->flash('success', 'Barang keluar manual berhasil disimpan.');
                $this->redirectRoute('barang-keluar.index', navigate: true);
            }
        } catch (RuntimeException $e) {
            $this->dispatch('keranjang-notify', icon: 'warning', pesan: $e->getMessage());
        }
    }

    public function render()
    {
        $order = $this->order();

        return view('livewire.barang-keluar-form', [
            'order'       => $order,
            // Item permintaan yang bisa discan (yang tidak lolos filter tidak ditampilkan)
            'itemDiminta' => $order
                ? $order->orderItems->filter(fn ($i) => $i->is_approved && $i->quantity > 0 && $i->reject_reason !== 'Barang rekondisi')
                : collect(),
        ]);
    }
}
