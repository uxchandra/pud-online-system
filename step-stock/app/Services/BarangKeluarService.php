<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangKeluarItem;
use App\Models\DepartmentBudget;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

/**
 * Transaksi barang keluar: manual (tanpa permintaan) dan hasil scan permintaan barang (order).
 * Kegagalan dilempar sebagai RuntimeException dengan pesan yang siap ditampilkan.
 */
class BarangKeluarService
{
    /**
     * Item order yang boleh discan: disetujui, qty > 0, bukan "Barang rekondisi".
     * Hasil: [barang_id => quantity]
     */
    public function itemBisaDiscan(Order $order, array $kecualiItemId = []): array
    {
        return $order->orderItems()
            ->where('is_approved', true)
            ->where('quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('reject_reason')->orWhere('reject_reason', '!=', 'Barang rekondisi'))
            ->whereNotIn('id', $kecualiItemId)
            ->pluck('quantity', 'barang_id')
            ->toArray();
    }

    /**
     * Barang keluar manual (tanpa permintaan), wajib ada catatan.
     *
     * @param  array  $items  [barang_id => qty]
     */
    public function simpanManual(string $tanggal, array $items, string $catatan, int $userId): BarangKeluar
    {
        return DB::transaction(function () use ($tanggal, $items, $catatan, $userId) {
            $bk = BarangKeluar::create([
                'order_id'       => null,
                'tanggal_keluar' => $tanggal,
                'user_id'        => $userId,
                'catatan'        => $catatan,
            ]);

            $detail = [];
            Barang::withoutActivityLogging(function () use ($items, $bk, &$detail) {
                foreach ($items as $barangId => $qty) {
                    $barang = Barang::lockForUpdate()->findOrFail($barangId);
                    if ($barang->stok < $qty) {
                        throw new RuntimeException("Stok barang {$barang->nama_barang} tidak mencukupi.");
                    }
                    $sebelum = (int) $barang->stok;
                    $barang->decrement('stok', $qty);

                    BarangKeluarItem::create(['barang_keluar_id' => $bk->id, 'barang_id' => $barang->id, 'quantity' => $qty]);

                    $detail[] = [
                        'kode'        => $barang->kode,
                        'nama_barang' => $barang->nama_barang,
                        'stok'        => ['before' => $sebelum, 'jumlah_keluar' => $qty, 'after' => $sebelum - $qty],
                    ];
                }
            });

            activity()
                ->performedOn($bk)
                ->withProperties([
                    'items'              => $detail,
                    'item_count'         => count($detail),
                    'action_type'        => 'create',
                    'manual_transaction' => true,
                    'catatan'            => $catatan,
                ])
                ->tap(fn (Activity $a) => $a->event_type = 'barang-keluar')
                ->log('Menambahkan barang keluar tanggal ' . date('d/m/Y', strtotime($bk->tanggal_keluar)));

            return $bk;
        });
    }

    /**
     * Ubah transaksi barang keluar: item lama yang tidak ada lagi dikembalikan stoknya, perubahan qty/barang baru
     * mengurangi stok. Untuk transaksi dari permintaan, stok terpesan & budget departemen ikut disesuaikan.
     *
     * @param  array  $baris  [['item_id' => ?int, 'barang_id' => int, 'qty' => int], ...]
     * @return string pesan hasil
     */
    public function perbarui(BarangKeluar $bk, string $tanggal, ?string $catatan, array $baris): string
    {
        return DB::transaction(function () use ($bk, $tanggal, $catatan, $baris) {
            $bk = BarangKeluar::with('items.barang', 'order.department', 'order.orderItems')->lockForUpdate()->findOrFail($bk->id);
            $dariOrder = (bool) $bk->order_id;
            $lama = $bk->items->keyBy('id');
            $dipakai = collect($baris)->pluck('item_id')->filter()->map(fn ($id) => (int) $id)->all();
            $perubahan = [];
            $dihapus = [];

            Barang::withoutActivityLogging(function () use ($bk, $lama, $baris, $dipakai, $dariOrder, &$perubahan, &$dihapus) {
                // Item lama yang dihapus: stok dikembalikan
                foreach ($lama as $id => $item) {
                    if (in_array($id, $dipakai, true)) {
                        continue;
                    }
                    $barang = Barang::lockForUpdate()->findOrFail($item->barang_id);
                    $dihapus[] = [
                        'kode' => $barang->kode, 'nama_barang' => $barang->nama_barang, 'quantity' => $item->quantity,
                        'stok' => ['before' => $barang->stok, 'after' => $barang->stok + $item->quantity, 'change' => +$item->quantity],
                    ];
                    $barang->stok += $item->quantity;
                    if ($dariOrder) {
                        $barang->stok_terpesan = max(0, ($barang->stok_terpesan ?? 0) + $item->quantity);
                    }
                    $barang->save();
                    $item->delete();
                }

                foreach ($baris as $b) {
                    $qty = (int) $b['qty'];
                    $barang = Barang::lockForUpdate()->findOrFail($b['barang_id']);
                    $sebelum = (int) $barang->stok;
                    $item = !empty($b['item_id']) ? $lama->get((int) $b['item_id']) : null;

                    if ($item) {
                        $qtyLama = (int) $item->quantity;
                        $selisih = $qty - $qtyLama;
                        if ($selisih === 0) {
                            continue;
                        }
                        if ($selisih > 0 && $barang->stok < $selisih) {
                            throw new RuntimeException("Stok barang {$barang->nama_barang} tidak mencukupi untuk perubahan quantity.");
                        }
                        $barang->stok -= $selisih;
                        if ($dariOrder) {
                            $barang->stok_terpesan = max(0, ($barang->stok_terpesan ?? 0) - $selisih);
                        }
                        $barang->save();
                        $item->update(['quantity' => $qty]);

                        $perubahan[] = [
                            'type' => 'quantity_changed',
                            'barang' => ['kode' => $barang->kode, 'nama_barang' => $barang->nama_barang],
                            'old_quantity' => $qtyLama,'new_quantity' => $qty, 'difference' => $selisih,
                            'stock_changes' => ['before' => $sebelum, 'after' => $barang->stok, 'change' => -$selisih],
                        ];
                    } else {
                        if ($barang->stok < $qty) {
                            throw new RuntimeException("Stok barang {$barang->nama_barang} tidak mencukupi.");
                        }
                        $barang->stok -= $qty;
                        if ($dariOrder) {
                            $barang->stok_terpesan = max(0, ($barang->stok_terpesan ?? 0) - $qty);
                        }
                        $barang->save();
                        BarangKeluarItem::create(['barang_keluar_id' => $bk->id, 'barang_id' => $barang->id, 'quantity' => $qty]);

                        $perubahan[] = [
                            'type' => 'item_added',
                            'barang' => ['kode' => $barang->kode, 'nama_barang' => $barang->nama_barang, 'quantity' => $qty],
                            'stock_changes' => ['before' => $sebelum, 'after' => $barang->stok, 'change' => -$qty],
                        ];
                    }
                }
            });

            if ($dariOrder && $bk->order && ($dihapus || $perubahan)) {
                $this->selaraskanOrder($bk, $lama->pluck('barang_id')->all());
            }

            $bk->update(['tanggal_keluar' => $tanggal, 'catatan' => $catatan]);

            if ($dihapus || $perubahan) {
                $props = $dihapus
                    ? ['deleted_items' => $dihapus, 'deleted_count' => count($dihapus), 'action_type' => 'delete']
                    : ['changes' => $perubahan, 'change_count' => count($perubahan), 'action_type' => 'update'];
                $props += $dariOrder
                    ? ['department_info' => ['id' => $bk->order?->department?->id, 'kode' => $bk->order?->department?->kode, 'name' => $bk->order?->department?->nama_departemen], 'order_id' => $bk->order_id]
                    : ['manual_transaction' => true, 'catatan' => $catatan];

                activity()
                    ->performedOn($bk)
                    ->withProperties($props)
                    ->tap(fn (Activity $a) => $a->event_type = 'barang-keluar')
                    ->log(($dihapus ? 'Menghapus' : 'Mengubah') . ' data barang keluar tanggal ' . date('d/m/Y', strtotime($tanggal)));
            }

            if (!$baris) {
                return $dariOrder
                    ? 'Semua item barang keluar berhasil dihapus. Stok dan budget telah dikembalikan.'
                    : 'Semua item barang keluar berhasil dihapus. Stok telah dikembalikan.';
            }

            return $dariOrder
                ? 'Barang keluar dari permintaan berhasil diperbarui (data permintaan & budget ikut disesuaikan).'
                : 'Barang keluar manual berhasil diperbarui.';
        });
    }

    /**
     * Samakan item permintaan dengan isi barang keluar, lalu total_cost & budget mengikuti selisih nilainya.
     * Item yang memang tidak pernah keluar (ditolak saat scan, rekondisi, sudah di-return) tidak disentuh.
     *
     * @param  array  $barangLama  barang_id yang ada di barang keluar sebelum diubah
     */
    private function selaraskanOrder(BarangKeluar $bk, array $barangLama): void
    {
        $order = $bk->order;
        $nilaiLama = (float) $order->orderItems()->where('is_approved', true)->sum(DB::raw('price * quantity'));
        $keluar = BarangKeluarItem::where('barang_keluar_id', $bk->id)->get()->groupBy('barang_id')->map(fn ($g) => (int) $g->sum('quantity'));
        $itemOrder = $order->orderItems()->get()->keyBy('barang_id');

        foreach ($keluar as $barangId => $qty) {
            $item = $itemOrder->get($barangId);
            if (!$item) {
                OrderItem::create([
                    'order_id' => $order->id, 'barang_id' => $barangId, 'quantity' => $qty, 'price' => Barang::find($barangId)->price,
                    'keterangan' => 'Ditambahkan dari edit barang keluar', 'is_approved' => true,
                ]);
                continue;
            }
            // Item yang sebelumnya ditolak / dihapus lalu dikeluarkan lagi: alasan lama tidak berlaku
            if (!$item->is_approved || (int) $item->quantity === 0) {
                $item->reject_reason = null;
            }
            $item->quantity = $qty;
            $item->is_approved = true;
            $item->save();
        }

        foreach (array_diff($barangLama, $keluar->keys()->all()) as $barangId) {
            $itemOrder->get($barangId)?->update(['quantity' => 0, 'is_approved' => false, 'reject_reason' => 'Dihapus dari barang keluar']);
        }

        $order->total_cost = $order->orderItems()->where('is_approved', true)->sum(DB::raw('price * quantity'));
        $order->save();

        $selisih = round((float) $order->total_cost - $nilaiLama, 2);
        $this->sesuaikanBudget($order, $selisih);
    }

    /**
     * Budget departemen periode berjalan berkurang sebesar $tambahan (negatif = dikembalikan).
     * Tambahan biaya harus tertutup saldo.
     */
    private function sesuaikanBudget(Order $order, float $tambahan): void
    {
        if ($tambahan == 0) {
            return;
        }
        $budget = DepartmentBudget::where('department_id', $order->department_id)->where('periode', now()->format('Y'))->lockForUpdate()->first();
        if (!$budget) {
            return;
        }
        if ($tambahan > 0 && (float) $budget->saldo_sisa < $tambahan) {
            throw new RuntimeException('Saldo department tidak mencukupi!');
        }
        $budget->saldo_sisa = (float) $budget->saldo_sisa - $tambahan;
        $budget->save();
    }

    /**
     * Proses hasil scan permintaan: semua barang yang bisa discan harus discan dengan qty sama persis
     * (kecuali item yang ditolak; nilainya dikembalikan ke budget). Stok & stok terpesan berkurang, order -> Ready.
     *
     * @param  array  $items    [barang_id => qty discan]
     * @param  array  $ditolak  [order_item_id => alasan]
     */
    public function prosesScanOrder(Order $order, string $tanggal, array $items, array $ditolak, int $userId): BarangKeluar
    {
        // Cegah proses ganda (klik dua kali / dua perangkat)
        $kunci = 'scan_process_' . $userId . '_' . $order->id;
        if (!Cache::add($kunci, true, 30)) {
            throw new RuntimeException('Proses scan sedang berlangsung, harap tunggu sebentar...');
        }

        try {
            if (BarangKeluar::where('order_id', $order->id)->where('user_id', $userId)->where('created_at', '>=', now()->subMinutes(5))->exists()) {
                throw new RuntimeException('Order ini sudah di-scan dalam 5 menit terakhir. Silakan cek data barang keluar.');
            }
            if ($order->status === 'Ready') {
                throw new RuntimeException('Order ini sudah pernah di-scan dan berstatus Ready!');
            }

            $diminta = $this->itemBisaDiscan($order, array_keys($ditolak));
            if (!$diminta) {
                throw new RuntimeException('Tidak ada barang yang bisa di-scan untuk order ini.');
            }

            foreach (array_keys($items) as $barangId) {
                if (!array_key_exists($barangId, $diminta)) {
                    throw new RuntimeException('Barang ' . Barang::find($barangId)?->nama_barang . ' tidak ada dalam order ini.');
                }
            }

            $belum = array_diff(array_keys($diminta), array_keys($items));
            if ($belum) {
                throw new RuntimeException('Terdapat barang yang belum discan: ' . Barang::whereIn('id', $belum)->pluck('nama_barang')->implode(', '));
            }

            foreach ($items as $barangId => $qty) {
                if ((int) $qty !== (int) $diminta[$barangId]) {
                    $nama = Barang::find($barangId)?->nama_barang;
                    throw new RuntimeException("Jumlah barang {$nama} tidak sesuai dengan request! Diminta: {$diminta[$barangId]}, Discan: {$qty}");
                }
            }

            $bk = DB::transaction(function () use ($order, $tanggal, $items, $ditolak, $userId) {
                $order = Order::lockForUpdate()->findOrFail($order->id);
                if ($order->status === 'Ready') {
                    throw new RuntimeException('Order ini sudah diproses oleh user lain!');
                }

                $refund = 0;
                foreach ($ditolak as $itemId => $alasan) {
                    $item = $order->orderItems()->whereKey($itemId)->where('is_approved', true)->first();
                    if ($item) {
                        $refund += (float) $item->price * (int) $item->quantity;
                        $item->update(['reject_reason' => $alasan, 'is_approved' => false]);
                    }
                }
                if ($refund > 0) {
                    $this->sesuaikanBudget($order, -round($refund, 2));
                    $order->total_cost = $order->orderItems()->where('is_approved', true)->sum(DB::raw('price * quantity'));
                }

                $bk = BarangKeluar::create(['order_id' => $order->id, 'tanggal_keluar' => $tanggal, 'user_id' => $userId]);

                $detail = [];
                foreach ($items as $barangId => $qty) {
                    $qty = (int) $qty;
                    $sebelum = (int) Barang::whereKey($barangId)->value('stok');

                    // Kurangi stok hanya bila cukup (atomik)
                    $ok = Barang::whereKey($barangId)->where('stok', '>=', $qty)->update([
                        'stok'          => DB::raw('stok - ' . $qty),
                        'stok_terpesan' => DB::raw('GREATEST(0, COALESCE(stok_terpesan, 0) - ' . $qty . ')'),
                    ]);
                    $barang = Barang::find($barangId);
                    if (!$ok) {
                        throw new RuntimeException("Stok barang {$barang->nama_barang} tidak mencukupi atau sudah digunakan oleh user lain.");
                    }

                    BarangKeluarItem::create(['barang_keluar_id' => $bk->id, 'barang_id' => $barangId, 'quantity' => $qty]);

                    $detail[] = [
                        'kode'        => $barang->kode,
                        'nama_barang' => $barang->nama_barang,
                        'stok'        => ['before' => $sebelum, 'jumlah_keluar' => $qty, 'after' => (int) $barang->stok],
                    ];
                }

                // Budget departemen sudah dipotong saat permintaan dibuat (OrderService::buat)
                $order->status = 'Ready';
                $order->save();

                $order->loadMissing('department');
                activity()
                    ->performedOn($bk)
                    ->withProperties([
                        'items'           => $detail,
                        'item_count'      => count($detail),
                        'action_type'     => 'create',
                        'department_info' => [
                            'id'   => $order->department?->id,
                            'kode' => $order->department?->kode,
                            'name' => $order->department?->nama_departemen ?? $order->department?->kode,
                        ],
                        'order_id'        => $order->id,
                    ])
                    ->tap(fn (Activity $a) => $a->event_type = 'barang-keluar')
                    ->log('Menambahkan barang keluar tanggal ' . date('d/m/Y', strtotime($bk->tanggal_keluar)));

                return $bk;
            });

            return $bk;
        } finally {
            Cache::forget($kunci);
        }
    }
}
