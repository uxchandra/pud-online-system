<?php

namespace App\Livewire;

use App\Models\Barang;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use RuntimeException;

/**
 * Buat / ubah permintaan barang (order). Tiap barang wajib diberi keterangan penggunaan.
 *
 * Baris barang dikelola di browser (Alpine) supaya tambah/hapus/pilih barang tidak menunggu server.
 * Server hanya dipakai untuk pencarian barang (cariBarang) dan simpan(); semua aturan
 * (barang aktif, stok, duplikat) dicek ulang di simpan() dari database.
 */
class OrderForm extends Component
{
    #[Locked]
    public $orderId = null;

    // Asal halaman edit (history / orders) untuk tujuan kembali
    #[Locked]
    public $dari = null;

    public $departmentId = '';
    public $tanggal_order = '';
    public $catatan = '';

    // [['rid', 'id', 'nama', 'stok', 'uom', 'harga', 'qty', 'keterangan'], ...] — diisi dari browser saat simpan
    public $items = [];

    public function mount($orderId = null, $dari = null)
    {
        $this->dari = $dari;
        $user = Auth::user();

        if ($orderId) {
            $order = Order::with('orderItems.barang')->findOrFail($orderId);
            abort_unless(self::bolehEdit($order, $user), 403);

            $this->orderId = $order->id;
            $this->departmentId = (string) $order->department_id;
            $this->tanggal_order = \Carbon\Carbon::parse($order->tanggal_order ?? $order->created_at)->format('Y-m-d\TH:i');
            $this->catatan = (string) $order->catatan;
            $this->items = $order->orderItems->filter(fn ($i) => $i->barang)
                ->map(fn ($i) => array_merge($this->dataBarang($i->barang), [
                    'rid'        => Str::random(10),
                    'qty'        => (int) $i->quantity,
                    'keterangan' => (string) $i->keterangan,
                ]))
                ->values()->all();
            return;
        }

        $dept = OrderService::departemenUser($user);
        $this->departmentId = (string) ($dept[0]['id'] ?? '');
    }

    // Superadmin & admin gudang selalu boleh; admin/kepala divisi hanya order dept sendiri yang belum diproses gudang
    public static function bolehEdit(Order $order, $user): bool
    {
        $role = $user->role->role;
        if (in_array($role, ['superadmin', 'admin gudang'])) {
            return true;
        }

        return in_array($role, ['admin divisi', 'kepala divisi'])
            && in_array($order->status, ['Pending', 'Approved by Kadiv'])
            && in_array($order->department_id, OrderService::userDepartmentIds($user));
    }

    // Data barang yang dibutuhkan baris di browser (harga hanya untuk role yang boleh melihat)
    protected function dataBarang(Barang $b): array
    {
        return [
            'id'    => $b->id,
            'nama'  => $b->nama_barang,
            'text'  => "{$b->nama_barang} (Stok tersedia: {$b->stok})",
            'stok'  => (int) $b->stok,
            'uom'   => $b->uom,
            'harga' => \App\Helpers\RoleHelper::canSeeHarga() ? (float) $b->price : 0,
        ];
    }

    // Barang yang sudah ada di order boleh stok 0 (mis. stoknya habis oleh order ini sendiri saat barang keluar)
    protected function tolakBarang(Barang $b, bool $sudahDiOrder = false): ?string
    {
        if ($b->status !== 'aktif') {
            return "Barang '{$b->nama_barang}' sudah tidak aktif dan tidak dapat dipesan.";
        }
        if (!$sudahDiOrder && (int) $b->stok <= 0) {
            return "Barang '{$b->nama_barang}' tidak tersedia (stok 0).";
        }
        return null;
    }

    // Pencarian Select2: hanya barang aktif, dengan gambar & data untuk mengisi baris langsung di browser
    #[Renderless]
    public function cariBarang($q = '')
    {
        $q = trim((string) $q);

        return Barang::where('status', 'aktif')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_barang', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")))
            // Abjad A–Z dulu; nama berawalan angka lalu simbol (mis. "(RUN OUT) ...") di belakang
            ->orderByRaw("CASE WHEN TRIM(nama_barang) REGEXP '^[A-Za-z]' THEN 0 WHEN TRIM(nama_barang) REGEXP '^[0-9]' THEN 1 ELSE 2 END")
            ->orderByRaw('TRIM(nama_barang)')
            ->limit(30)
            ->get(['id', 'kode', 'nama_barang', 'stok', 'uom', 'gambar', 'price', 'status'])
            ->map(fn ($b) => array_merge($this->dataBarang($b), [
                'gambar' => $b->gambar ? asset('storage/' . $b->gambar) : null,
            ]))
            ->all();
    }

    public function simpan(OrderService $service)
    {
        $this->items = array_values((array) $this->items);

        $aturan = [
            'items'              => 'required|array|min:1',
            'items.*.id'         => 'required|integer',
            'items.*.qty'        => 'required|integer|min:1',
            'items.*.keterangan' => 'required|string|max:255',
        ];
        if ($this->orderId) {
            $aturan['tanggal_order'] = 'required|date';
        } else {
            $aturan['departmentId'] = 'required';
        }

        $this->validate($aturan, [
            'items.required'               => 'Tambahkan minimal satu barang!',
            'items.min'                    => 'Tambahkan minimal satu barang!',
            'items.*.id.required'          => 'Pilih barang.',
            'items.*.qty.required'         => 'Jumlah wajib diisi.',
            'items.*.qty.min'              => 'Jumlah minimal 1.',
            'items.*.keterangan.required'  => 'Keterangan penggunaan wajib diisi.',
            'departmentId.required'        => 'Pilih department.',
        ]);

        // Cek ulang dari database (data baris dari browser tidak dipercaya)
        $barangs = Barang::whereIn('id', array_column($this->items, 'id'))->get()->keyBy('id');
        $order = $this->orderId ? Order::with('orderItems')->findOrFail($this->orderId) : null;
        $qtyLama = $order ? $order->orderItems->pluck('quantity', 'barang_id') : collect();
        $sudahKeluar = $order && in_array($order->status, ['Ready', 'Completed']);
        $sudahAda = [];
        foreach ($this->items as $i => $it) {
            $b = $barangs->get((int) $it['id']);
            if (!$b) {
                $this->addError("items.$i.id", 'Barang tidak ditemukan.');
                continue;
            }
            if (isset($sudahAda[$b->id])) {
                $this->addError("items.$i.id", 'Barang ini sudah ada di baris lain.');
                continue;
            }
            $sudahAda[$b->id] = true;

            $qty = (int) $it['qty'];
            $lama = (int) $qtyLama->get($b->id, 0);
            // Bila barang sudah keluar, stok sudah terpotong qty lama: yang dibutuhkan hanya tambahannya
            $dibutuhkan = $sudahKeluar ? $qty - $lama : $qty;

            if ($tolak = $this->tolakBarang($b, $qtyLama->has($b->id))) {
                $this->addError("items.$i.id", $tolak);
            } elseif ($qty > $lama && $dibutuhkan > (int) $b->stok) {
                // Item baru / jumlah yang dinaikkan tidak boleh melebihi stok
                $this->addError("items.$i.qty", "Melebihi stok tersedia ({$b->stok}).");
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $data = array_map(fn ($it) => ['barang_id' => (int) $it['id'], 'qty' => (int) $it['qty'], 'keterangan' => trim($it['keterangan'])], $this->items);

        try {
            if ($this->orderId) {
                $service->perbarui(Order::findOrFail($this->orderId), $this->tanggal_order, $this->catatan ?: null, $data);
                session()->flash('success', 'Permintaan berhasil diperbarui.');
                $this->redirectRoute($this->dari === 'history' ? 'history-orders.index' : 'orders.index', navigate: true);
            } else {
                $service->buat(Auth::user(), (int) $this->departmentId, $data);
                session()->flash('success', 'Permintaan barang berhasil dibuat.');
                $this->redirectRoute('orders.index', navigate: true);
            }
        } catch (RuntimeException $e) {
            $this->dispatch('keranjang-notify', icon: 'error', pesan: $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.order-form', [
            'order'       => $this->orderId ? Order::with('department')->find($this->orderId) : null,
            'departemen'  => OrderService::departemenUser(Auth::user()),
            'lihatHarga'  => \App\Helpers\RoleHelper::canSeeHarga(),
        ]);
    }
}
