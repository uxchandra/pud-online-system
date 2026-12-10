<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangKeluarItem;
use App\Models\BarangNg;
use App\Models\DepartmentBudget;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

/**
 * Aksi permintaan barang (approve, hapus, selesaikan) yang dipakai bersama
 * oleh OrderController dan komponen Livewire OrderTable.
 * Tiap aksi mengembalikan ['type' => success|error|info, 'message' => ...].
 */
class OrderService
{
    /** Department yang approval-nya langsung ke kepala gudang (tanpa kepala divisi) */
    public const BYPASS_DEPARTMENTS = ['PUD', 'Jishuken'];

    public static function userDepartmentIds(User $user): array
    {
        if ($user->userDepartments && $user->userDepartments->count() > 0) {
            return $user->userDepartments->pluck('department_id')->toArray();
        }

        return $user->department_id ? [$user->department_id] : [];
    }

    /**
     * Kepala divisi: Pending -> Approved by Kadiv.
     * Kepala gudang: pilih item yang disetujui; item lain wajib diberi alasan, stok terpesan & budget-nya dikembalikan.
     *
     * @param  array  $approvedItems  id order_item yang disetujui (khusus kepala gudang)
     * @param  array  $rejectReasons  [order_item_id => alasan] untuk item yang ditolak
     */
    public function approve(Order $order, User $user, array $approvedItems = [], array $rejectReasons = []): array
    {
        $userRole = $user->role->role;
        $isBypassDepartment = in_array($order->department->kode, self::BYPASS_DEPARTMENTS);

        if ($userRole === 'kepala divisi') {
            if (!in_array($order->department_id, self::userDepartmentIds($user))) {
                return ['type' => 'error', 'message' => 'Anda hanya dapat menyetujui permintaan dari department Anda.'];
            }

            if ($isBypassDepartment) {
                return ['type' => 'info', 'message' => 'Permintaan dari ' . $order->department->kode . ' langsung diproses ke approval gudang'];
            }

            if ($order->status !== 'Pending') {
                return ['type' => 'error', 'message' => 'Status order tidak valid untuk disetujui.'];
            }

            $order->status = 'Approved by Kadiv';
            $order->approved_by_kadiv = $user->id;
            $order->tanggal_approve_kadiv = now();
            $order->save();

            return ['type' => 'success', 'message' => 'Permintaan berhasil disetujui.'];
        }

        if ($userRole !== 'kepala gudang') {
            return ['type' => 'error', 'message' => 'Anda tidak memiliki izin untuk melakukan aksi ini.'];
        }

        // PUD/Jishuken bisa di-approve dari Pending; lainnya hanya dari Approved by Kadiv
        $validStatuses = $isBypassDepartment ? ['Pending', 'Approved by Kadiv'] : ['Approved by Kadiv'];
        if (!in_array($order->status, $validStatuses)) {
            return ['type' => 'error', 'message' => 'Status order tidak valid untuk disetujui.'];
        }

        $approvedItems = array_map('intval', $approvedItems);

        DB::beginTransaction();
        try {
            $hasApprovedItems = false;

            foreach ($order->orderItems as $item) {
                $isApproved = in_array($item->id, $approvedItems, true);
                $item->is_approved = $isApproved;

                if ($isApproved) {
                    $hasApprovedItems = true;
                    $item->reject_reason = null;
                } else {
                    $rejectReason = trim((string) ($rejectReasons[$item->id] ?? ''));
                    if ($rejectReason === '') {
                        throw new \Exception('Alasan penolakan harus diisi untuk item: ' . $item->barang->nama_barang);
                    }
                    $item->reject_reason = mb_substr($rejectReason, 0, 255);

                    // Kembalikan stok terpesan untuk item yang ditolak
                    $barang = $item->barang;
                    Barang::withoutActivityLogging(function () use ($barang, $item) {
                        $barang->stok_terpesan = max(0, ($barang->stok_terpesan ?? 0) - $item->quantity);
                        $barang->save();
                    });

                    // Kembalikan budget department untuk item yang ditolak
                    $departmentBudget = DepartmentBudget::where('department_id', $order->department_id)
                        ->where('periode', now()->format('Y'))
                        ->first();
                    if ($departmentBudget) {
                        $departmentBudget->saldo_sisa += $item->price * $item->quantity;
                        $departmentBudget->save();
                    }
                }

                $item->save();
            }

            if ($hasApprovedItems) {
                $order->status = 'Approved by Kagud';
                $order->approved_by_kagud = $user->id;
                $order->tanggal_approve_kagud = now();

                // Untuk PUD/Jishuken yang di-approve dari Pending, set juga data approve kadiv
                if ($isBypassDepartment && $order->status_before_approval === 'Pending') {
                    $order->approved_by_kadiv = $user->id;
                    $order->tanggal_approve_kadiv = now();
                }

                $order->total_cost = $order->orderItems()->where('is_approved', true)->sum(DB::raw('price * quantity'));
            } else {
                $order->status = 'Rejected';
                $order->approved_by_kagud = $user->id;
                $order->tanggal_approve_kagud = now();

                // Untuk PUD/Jishuken yang di-reject dari Pending, set juga data approve kadiv
                if ($isBypassDepartment && $order->approved_by_kadiv === null) {
                    $order->approved_by_kadiv = $user->id;
                    $order->tanggal_approve_kadiv = now();
                }

                $order->total_cost = 0;
            }

            $order->save();
            DB::commit();

            return [
                'type'    => 'success',
                'message' => $hasApprovedItems
                    ? 'Permintaan berhasil diproses. Beberapa item disetujui.'
                    : 'Permintaan berhasil diproses. Semua item ditolak.',
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['type' => 'error', 'message' => 'Gagal memproses approval: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus order: kembalikan budget; kembalikan stok (Ready/Completed) atau stok terpesan (status lain).
     */
    public function destroy(Order $order): array
    {
        DB::beginTransaction();
        try {
            $statusBefore = $order->status;

            $departmentBudget = DepartmentBudget::where('department_id', $order->department_id)
                ->where('periode', now()->format('Y'))
                ->first();
            if ($departmentBudget) {
                $departmentBudget->saldo_sisa += $order->total_cost;
                $departmentBudget->save();
            }

            if (in_array($order->status, ['Ready', 'Completed'])) {
                // Barang sudah keluar: kembalikan stok lalu hapus barang keluar terkait
                foreach ($order->barangKeluar as $bk) {
                    foreach ($bk->items as $item) {
                        $barang = Barang::findOrFail($item->barang_id);
                        Barang::withoutActivityLogging(function () use ($barang, $item) {
                            $barang->stok += $item->quantity;
                            $barang->save();
                        });
                    }
                    $bk->items()->delete();
                    $bk->delete();
                }
            } else {
                foreach ($order->orderItems as $item) {
                    $barang = $item->barang;
                    Barang::withoutActivityLogging(function () use ($barang, $item) {
                        $barang->stok_terpesan = max(0, ($barang->stok_terpesan ?? 0) - $item->quantity);
                        $barang->save();
                    });
                }
            }

            $order->delete();
            DB::commit();

            $message = match ($statusBefore) {
                'Pending', 'Approved by Kadiv' => 'PB berhasil dihapus.',
                'Approved by Kagud'            => 'Order berhasil dihapus dan budget telah dikembalikan.',
                'Ready', 'Completed'           => 'Order berhasil dihapus dan stok barang telah dikembalikan ke gudang.',
                default                        => 'Order berhasil dihapus.',
            };

            return ['type' => 'success', 'message' => $message];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['type' => 'error', 'message' => 'Terjadi kesalahan saat menghapus order: ' . $e->getMessage()];
        }
    }

    public function complete(Order $order): array
    {
        if ($order->status !== 'Ready') {
            return ['type' => 'error', 'message' => 'Status order tidak valid untuk diselesaikan.'];
        }

        $order->status = 'Completed';
        $order->save();

        return ['type' => 'success', 'message' => 'Order berhasil diselesaikan.'];
    }

    /** Item order yang masih bisa di-return (disetujui, qty > 0, belum di-return penuh) */
    public static function itemBisaReturn(Order $order)
    {
        return $order->orderItems()
            ->where('is_approved', true)
            ->where('quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('reject_reason')->orWhere('reject_reason', 'NOT LIKE', 'RETURNED:%'))
            ->with('barang')
            ->get();
    }

    private function sesuaikanBudget(Order $order, float $selisih): void
    {
        if ($selisih == 0) {
            return;
        }
        $budget = DepartmentBudget::where('department_id', $order->department_id)->where('periode', now()->format('Y'))->lockForUpdate()->first();
        if ($budget) {
            $budget->saldo_sisa = (float) $budget->saldo_sisa + $selisih;
            $budget->save();
        }
    }

    /**
     * Kelola item yang sudah disetujui kepala gudang sebelum discan: reject penuh atau kurangi qty.
     * Kelebihan stok terpesan & budget dikembalikan. Semua item habis -> order Rejected.
     *
     * @param  array  $ubah  [order_item_id => ['reject' => bool, 'qty' => int, 'alasan' => ?string]]
     * @return string pesan hasil
     * @throws RuntimeException
     */
    public function kelolaReject(Order $order, array $ubah): string
    {
        return DB::transaction(function () use ($order, $ubah) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $ada = false;

            foreach ($order->orderItems()->where('is_approved', true)->with('barang')->get() as $item) {
                $u = $ubah[$item->id] ?? null;
                if (!$u) {
                    continue;
                }
                $asli = (int) $item->quantity;
                $reject = !empty($u['reject']);
                $baru = $reject ? 0 : max(0, min($asli, (int) $u['qty']));
                $alasan = trim((string) ($u['alasan'] ?? ''));

                if (($reject || $baru === 0) && $alasan === '') {
                    throw new RuntimeException("Item '{$item->barang?->nama_barang}' memerlukan alasan karena di-reject atau quantity = 0.");
                }
                if (!$reject && $baru === $asli) {
                    continue;
                }

                $item->quantity = $baru;
                if ($reject) {
                    $item->is_approved = false;
                }
                if ($alasan !== '') {
                    $item->reject_reason = mb_substr($alasan, 0, 255);
                }
                $item->save();

                // Kembalikan stok terpesan & budget sebesar qty yang dibatalkan
                $kembali = $asli - $baru;
                if ($kembali > 0 && $item->barang) {
                    Barang::withoutActivityLogging(function () use ($item, $kembali) {
                        $item->barang->stok_terpesan = max(0, ($item->barang->stok_terpesan ?? 0) - $kembali);
                        $item->barang->save();
                    });
                    $this->sesuaikanBudget($order, (float) $item->price * $kembali);
                }
                $ada = true;
            }

            if (!$ada) {
                throw new RuntimeException('Tidak ada perubahan yang dilakukan.');
            }

            $sisa = $order->orderItems()->where('is_approved', true)->where('quantity', '>', 0);
            if ((clone $sisa)->exists()) {
                $order->total_cost = (clone $sisa)->sum(DB::raw('price * quantity'));
                $order->status = 'Approved by Kagud';
                $order->save();
                return 'Perubahan berhasil diproses. Lanjutkan ke scan barang.';
            }

            $order->status = 'Rejected';
            $order->total_cost = 0;
            $order->save();
            return 'Semua item di-reject. Order ditandai sebagai Rejected.';
        });
    }

    /**
     * Return barang dari permintaan yang sudah keluar (Ready/Completed), opsional ditukar barang lain.
     * Barang normal kembali ke stok; "Rusak/cacat" masuk data barang NG. Barang keluar & budget disesuaikan.
     *
     * @param  array  $baris  [['order_item_id', 'qty', 'alasan', 'tukar_barang_id' => ?int, 'tukar_qty' => ?int], ...]
     * @return string pesan hasil
     * @throws RuntimeException
     */
    public function prosesReturn(Order $order, array $baris, User $user): string
    {
        return DB::transaction(function () use ($order, $baris, $user) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if (!in_array($order->status, ['Ready', 'Completed'])) {
                throw new RuntimeException('Order dengan status ini tidak dapat di-return.');
            }

            $bisa = self::itemBisaReturn($order)->keyBy('id');
            $bk = $order->barangKeluar()->first();
            $refund = 0;
            $biayaTukar = 0;
            $detailReturn = [];
            $detailTukar = [];
            $jumlahNg = 0;

            foreach ($baris as $b) {
                $item = $bisa->get((int) $b['order_item_id']);
                $qty = (int) $b['qty'];
                $alasan = trim((string) $b['alasan']);
                if (!$item) {
                    throw new RuntimeException('Barang tidak ditemukan dalam order atau sudah di-return/exchange.');
                }
                if ($alasan === '') {
                    throw new RuntimeException('Alasan return wajib diisi untuk setiap barang!');
                }
                if ($qty < 1 || $qty > $item->quantity) {
                    throw new RuntimeException("Quantity untuk '{$item->barang->nama_barang}' ({$qty}) melebihi quantity yang tersedia ({$item->quantity}).");
                }

                if ($alasan === 'Rusak/cacat') {
                    // Barang rusak tidak kembali ke stok, dicatat sebagai barang NG
                    BarangNg::create([
                        'waktu_scan' => now(), 'barang_id' => $item->barang_id, 'qty' => $qty, 'user_id' => $user->id,
                        'keterangan' => "Return dari permintaan #{$order->id} - {$alasan}",
                    ]);
                    $jumlahNg++;
                } else {
                    Barang::withoutActivityLogging(function () use ($item, $qty) {
                        $item->barang->stok += $qty;
                        $item->barang->save();
                    });
                }
                $refund += (float) $item->price * $qty;

                $item->quantity -= $qty;
                if ($item->quantity <= 0) {
                    $item->quantity = 0;
                    $item->reject_reason = "RETURNED: {$alasan}";
                }
                $item->save();

                // Barang keluar ikut dikurangi
                if ($bk && ($bki = $bk->items()->where('barang_id', $item->barang_id)->first())) {
                    $qty >= $bki->quantity ? $bki->delete() : $bki->update(['quantity' => $bki->quantity - $qty]);
                }
                $detailReturn[] = ['kode' => $item->barang->kode, 'nama_barang' => $item->barang->nama_barang, 'quantity' => $qty, 'reason' => $alasan];

                // Tukar dengan barang lain (opsional)
                if (!empty($b['tukar_barang_id'])) {
                    $tukar = Barang::lockForUpdate()->find($b['tukar_barang_id']);
                    $tukarQty = max(1, (int) ($b['tukar_qty'] ?? 1));
                    if (!$tukar) {
                        throw new RuntimeException('Barang pengganti tidak ditemukan.');
                    }
                    if ($tukar->stok < $tukarQty) {
                        throw new RuntimeException("Stok barang '{$tukar->nama_barang}' tidak mencukupi untuk exchange (tersedia: {$tukar->stok}, diminta: {$tukarQty}).");
                    }
                    Barang::withoutActivityLogging(function () use ($tukar, $tukarQty) {
                        $tukar->stok -= $tukarQty;
                        $tukar->save();
                    });
                    $biayaTukar += (float) $tukar->price * $tukarQty;

                    OrderItem::create([
                        'order_id' => $order->id, 'barang_id' => $tukar->id, 'quantity' => $tukarQty, 'price' => $tukar->price,
                        'keterangan' => "tukar dari: {$item->barang->nama_barang}", 'is_approved' => true, 'reject_reason' => null,
                    ]);
                    $bk = $bk ?: \App\Models\BarangKeluar::create(['order_id' => $order->id, 'tanggal_keluar' => now(), 'user_id' => $user->id]);
                    BarangKeluarItem::create(['barang_keluar_id' => $bk->id, 'barang_id' => $tukar->id, 'quantity' => $tukarQty]);
                    $detailTukar[] = ['kode' => $tukar->kode, 'nama_barang' => $tukar->nama_barang, 'quantity' => $tukarQty];
                }
            }

            // Barang keluar yang sudah kosong dihapus
            if ($bk && !$bk->items()->exists()) {
                $bk->delete();
            }

            // Budget: tambah sebesar refund, kurangi sebesar biaya tukar
            $selisih = $biayaTukar - $refund;
            if ($selisih > 0) {
                $budget = DepartmentBudget::where('department_id', $order->department_id)->where('periode', now()->format('Y'))->lockForUpdate()->first();
                if ($budget && (float) $budget->saldo_sisa < $selisih) {
                    throw new RuntimeException('Saldo department tidak mencukupi untuk exchange. Kekurangan: ' . number_format($selisih - (float) $budget->saldo_sisa));
                }
            }
            $this->sesuaikanBudget($order, -$selisih);

            $order->total_cost = $order->orderItems()->where('is_approved', true)->sum(DB::raw('price * quantity'));
            $order->save();

            $nama = array_column($detailReturn, 'nama_barang');
            activity()
                ->causedBy($user)
                ->performedOn($order)
                ->withProperties([
                    'event_type'       => 'orders',
                    'action_type'      => 'return',
                    'order_id'         => $order->id,
                    'returned_items'   => $nama,
                    'return_details'   => $detailReturn,
                    'exchange_details' => $detailTukar,
                    'ng_items_count'   => $jumlahNg,
                    'order_info'       => ['total_refund' => $refund, 'total_exchange_cost' => $biayaTukar, 'net_difference' => $selisih, 'new_total_cost' => $order->total_cost],
                ])
                ->tap(fn (Activity $a) => $a->event_type = 'orders')
                ->log('Return order: ' . implode(', ', $nama));

            $pesan = 'Return berhasil diproses.';
            if ($jumlahNg) {
                $pesan .= " {$jumlahNg} barang rusak/cacat telah masuk ke data NG.";
            }
            if ($detailTukar) {
                $pesan .= ' Barang exchange telah ditambahkan ke order.';
            }
            return $pesan . ' Stok, budget, dan data barang keluar telah disesuaikan.';
        });
    }

    /**
     * Department yang bisa dipakai user untuk membuat permintaan (user_departments, fallback users.department_id).
     * Hasil: [['id', 'kode', 'nama', 'is_primary'], ...], primary di urutan pertama.
     */
    public static function departemenUser(User $user): array
    {
        if ($user->userDepartments && $user->userDepartments->count() > 0) {
            return $user->userDepartments->loadMissing('department')
                ->sortByDesc('is_primary')
                ->map(fn ($ud) => ['id' => $ud->department_id, 'kode' => $ud->department?->kode, 'nama' => $ud->department?->nama_departemen, 'is_primary' => (bool) $ud->is_primary])
                ->values()->all();
        }

        return $user->department
            ? [['id' => $user->department->id, 'kode' => $user->department->kode, 'nama' => $user->department->nama_departemen, 'is_primary' => true]]
            : [];
    }

    /**
     * Buat permintaan baru: stok terpesan bertambah, budget departemen periode berjalan langsung dipotong.
     *
     * @param  array  $items  [['barang_id' => int, 'qty' => int, 'keterangan' => string], ...]
     * @throws RuntimeException pesan siap tampil
     */
    public function buat(User $user, int $departmentId, array $items, ?string $catatan = null): Order
    {
        if (!in_array($departmentId, self::userDepartmentIds($user))) {
            throw new RuntimeException('Anda tidak memiliki akses ke department yang dipilih.');
        }

        return DB::transaction(function () use ($user, $departmentId, $items, $catatan) {
            $total = 0;
            $barangs = [];
            foreach ($items as $it) {
                $barang = Barang::lockForUpdate()->find($it['barang_id']);
                $qty = (int) $it['qty'];
                if (!$barang) {
                    throw new RuntimeException('Barang tidak ditemukan');
                }
                if ($barang->status !== 'aktif') {
                    throw new RuntimeException("Barang '{$barang->nama_barang}' sudah tidak aktif dan tidak dapat dipesan.");
                }
                $stok = (int) ($barang->stok ?? 0);
                if ($stok <= 0) {
                    throw new RuntimeException("Barang '{$barang->nama_barang}' tidak tersedia (stok: {$stok})");
                }
                if ($qty > $stok) {
                    throw new RuntimeException("Quantity barang '{$barang->nama_barang}' ({$qty}) melebihi stok tersedia ({$stok})");
                }

                Barang::withoutActivityLogging(function () use ($barang, $qty) {
                    $barang->stok_terpesan = ($barang->stok_terpesan ?? 0) + $qty;
                    $barang->save();
                });
                $total += (float) $barang->price * $qty;
                $barangs[$barang->id] = $barang;
            }

            $periode = now()->format('Y');
            $budget = DepartmentBudget::where('department_id', $departmentId)->where('periode', $periode)->lockForUpdate()->first();
            if (!$budget) {
                throw new RuntimeException("Budget untuk department ini belum diatur untuk periode {$periode}.");
            }
            if ((float) $budget->saldo_sisa < $total) {
                throw new RuntimeException('Saldo department tidak mencukupi!');
            }
            $budget->saldo_sisa = (float) $budget->saldo_sisa - $total;
            $budget->save();

            $order = Order::create([
                'requester_id'  => $user->id,
                'department_id' => $departmentId,
                'status'        => 'Pending',
                'catatan'       => $catatan,
                'tanggal_order' => now(),
                'total_cost'    => $total,
            ]);

            foreach ($items as $it) {
                OrderItem::create([
                    'order_id'   => $order->id,
                    'barang_id'  => $it['barang_id'],
                    'quantity'   => (int) $it['qty'],
                    'price'      => $barangs[$it['barang_id']]->price,
                    'keterangan' => $it['keterangan'],
                ]);
            }

            return $order;
        });
    }

    /**
     * Ubah item permintaan: total_cost dihitung ulang dan budget departemen mengikuti selisihnya.
     * Bila order sudah Ready/Completed, stok & item barang keluar ikut disesuaikan.
     * Item yang sudah ditolak tidak lagi memegang stok maupun budget, jadi tidak ikut dihitung.
     *
     * @param  array  $items  [['barang_id' => int, 'qty' => int, 'keterangan' => string], ...]
     * @throws RuntimeException pesan siap tampil
     */
    public function perbarui(Order $order, string $tanggal, ?string $catatan, array $items): void
    {
        DB::transaction(function () use ($order, $tanggal, $catatan, $items) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $sudahKeluar = in_array($order->status, ['Ready', 'Completed']);
            $bk = $sudahKeluar ? $order->barangKeluar()->first() : null;

            $barangs = Barang::whereIn('id', array_column($items, 'barang_id'))->lockForUpdate()->get()->keyBy('id');
            $order->tanggal_order = $tanggal;
            $order->catatan = $catatan;

            $lama = $order->orderItems()->with(['barang' => fn ($q) => $q->lockForUpdate()])->get();
            $aktif = fn (OrderItem $i) => $i->is_approved === null || (bool) $i->is_approved;
            $nilaiLama = $lama->filter($aktif)->sum(fn ($i) => (float) $i->price * (int) $i->quantity);
            $snapshot = $lama->keyBy('barang_id')->map(fn ($i) => ['quantity' => $i->quantity, 'keterangan' => $i->keterangan]);
            $dipakai = [];
            $perubahan = [];

            foreach ($items as $it) {
                $barang = $barangs[$it['barang_id']];
                $qty = (int) $it['qty'];
                $data = ['order_id' => $order->id, 'barang_id' => $barang->id, 'quantity' => $qty, 'price' => $barang->price, 'keterangan' => $it['keterangan']];
                $ada = $lama->firstWhere('barang_id', $barang->id);

                if ($ada) {
                    if (!$sudahKeluar && $qty > $ada->quantity && $barang->stok < $qty) {
                        throw new RuntimeException("Stok barang '{$barang->nama_barang}' tidak mencukupi. Tersedia: {$barang->stok}, dibutuhkan: {$qty}");
                    }
                    if ($sudahKeluar && $aktif($ada) && $ada->quantity != $qty) {
                        $selisih = $qty - $ada->quantity;
                        if ($selisih > 0 && $barang->stok < $selisih) {
                            throw new RuntimeException("Stok barang '{$barang->nama_barang}' tidak mencukupi. Tersedia: {$barang->stok}, dibutuhkan: {$selisih}");
                        }
                        Barang::withoutActivityLogging(function () use ($barang, $selisih) {
                            $barang->stok -= $selisih;
                            $barang->save();
                        });
                        $bk?->items()->where('barang_id', $barang->id)->update(['quantity' => $qty]);
                    }
                    $ada->update($data);
                    $dipakai[] = $ada->id;
                    $perubahan[] = [
                        'type' => 'modified',
                        'old'  => ['kode' => $barang->kode, 'nama_barang' => $barang->nama_barang, 'quantity' => $snapshot[$barang->id]['quantity'], 'keterangan' => $snapshot[$barang->id]['keterangan']],
                        'new'  => ['kode' => $barang->kode, 'nama_barang' => $barang->nama_barang, 'quantity' => $qty, 'keterangan' => $it['keterangan']],
                    ];
                } else {
                    if ($barang->stok < $qty) {
                        throw new RuntimeException("Stok barang '{$barang->nama_barang}' tidak mencukupi. Tersedia: {$barang->stok}, dibutuhkan: {$qty}");
                    }
                    if ($sudahKeluar) {
                        Barang::withoutActivityLogging(function () use ($barang, $qty) {
                            $barang->stok -= $qty;
                            $barang->save();
                        });
                        if ($bk) {
                            BarangKeluarItem::create(['barang_keluar_id' => $bk->id, 'barang_id' => $barang->id, 'quantity' => $qty]);
                        }
                    }
                    // Item baru: otomatis disetujui bila barang sudah keluar, selain itu menunggu approval
                    OrderItem::create($data + ['is_approved' => $sudahKeluar ? true : null]);
                    $perubahan[] = ['type' => 'item_added', 'barang' => ['kode' => $barang->kode, 'nama_barang' => $barang->nama_barang, 'quantity' => $qty, 'keterangan' => $it['keterangan']]];
                }
            }

            $dihapus = [];
            foreach ($lama->whereNotIn('id', $dipakai) as $item) {
                if ($sudahKeluar) {
                    if ($aktif($item) && $item->barang) {
                        Barang::withoutActivityLogging(function () use ($item) {
                            $item->barang->stok += $item->quantity;
                            $item->barang->save();
                        });
                    }
                    $bk?->items()->where('barang_id', $item->barang_id)->delete();
                }
                $dihapus[] = ['kode' => $item->barang?->kode, 'nama_barang' => $item->barang?->nama_barang, 'quantity' => $item->quantity, 'keterangan' => $item->keterangan];
                $item->delete();
            }

            $order->total_cost = $order->orderItems()
                ->where(fn ($q) => $q->whereNull('is_approved')->orWhere('is_approved', true))
                ->sum(DB::raw('price * quantity'));
            $order->save();

            // Budget mengikuti selisih nilai item; tambahan biaya harus tertutup saldo
            $selisihBiaya = round((float) $order->total_cost - $nilaiLama, 2);
            if ($selisihBiaya > 0) {
                $budget = DepartmentBudget::where('department_id', $order->department_id)->where('periode', now()->format('Y'))->lockForUpdate()->first();
                if (!$budget) {
                    throw new RuntimeException('Budget untuk department ini belum diatur untuk periode ' . now()->format('Y') . '.');
                }
                if ((float) $budget->saldo_sisa < $selisihBiaya) {
                    throw new RuntimeException('Saldo department tidak mencukupi!');
                }
            }
            $this->sesuaikanBudget($order, -$selisihBiaya);

            $nama = $barangs->pluck('nama_barang')->all();
            activity()
                ->causedBy(auth()->user())
                ->performedOn($order)
                ->withProperties([
                    'event_type'    => 'orders',
                    'action_type'   => 'update',
                    'order_id'      => $order->id,
                    'items_changed' => $nama,
                    'changes'       => $perubahan,
                    'deleted_items' => $dihapus,
                    'order_info'    => ['tanggal_order' => $order->tanggal_order, 'catatan' => $order->catatan, 'total_cost' => $order->total_cost],
                ])
                ->tap(fn (Activity $a) => $a->event_type = 'orders')
                ->log('Mengubah data order: ' . implode(', ', $nama));
        });
    }
}
