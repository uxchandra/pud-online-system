<?php

namespace App\Services;

use App\Models\PbDetail;
use App\Models\PbIn;
use App\Models\SupplierDelivery;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sinkronisasi PB dengan sistem invoice (hosting Rumahweb).
 *
 * Hosting tidak bisa menghubungi server lokal ini, jadi semua koneksi dimulai dari sini:
 * - push(): kirim event di sync_outbox ke POST {invoice}/api/sync/events
 *     pb.submitted : PB baru dibuat di gudang
 *     pb.progress  : qty diterima berubah (barang masuk / Control PB)
 *     delivery.received : surat jalan supplier di-Scan SJ (qty diterima per item SJ)
 * - pull(): ambil perubahan dari GET {invoice}/api/sync/changes?after=<id terakhir>
 *     pb.updated   : manager approve/tolak/ubah qty/isi PO
 *     delivery.created / delivery.cancelled : surat jalan dibuat / dibatalkan supplier di SIS
 * - ambilSjTerbuka(): ambil semua SJ yang belum diterima (sekali setelah update, untuk SJ yang terlewat)
 *
 * Dijalankan tiap menit oleh `php artisan sync:invoice` (scheduler). Event juga dicoba
 * dikirim langsung setelah transaksi selesai supaya PB cepat sampai.
 */
class InvoiceSync
{
    public static function aktif(): bool
    {
        return config('sync.invoice_url') !== '' && filled(config('sync.token'));
    }

    /* ---------- Event dari gudang ---------- */

    /**
     * Antrekan PB baru (beserta item & salinan data barangnya) untuk dikirim ke invoice.
     */
    public function kirimPb(PbIn $pb): void
    {
        $pb->loadMissing('details.barang.supplier', 'details.barang.jenis', 'createdBy');

        // Tandai dulu sebelum antre: di luar transaksi, antrekan() langsung push() dan menandai 'terkirim'
        $pb->forceFill(['sync_status' => 'menunggu_kirim', 'sync_error' => null])->saveQuietly();

        $this->antrekan('pb.submitted', $pb, [
            'uuid'              => $pb->uuid,
            'source_id'         => $pb->id,
            'nomor_pb'          => $pb->nomor_pb,
            'tanggal_pengajuan' => \Carbon\Carbon::parse($pb->tanggal_pengajuan)->toIso8601String(),
            'dibuat_oleh'       => $pb->createdBy?->name,
            // Kode departemen pemohon (IT, PUD, ...): di SIS dipakai untuk "Checked by" pada PO
            'departemen'        => $pb->createdBy?->getPrimaryDepartment()?->kode,
            'catatan'           => $pb->catatan,
            'items'             => $pb->details->map(fn (PbDetail $d) => [
                'uuid'            => $d->uuid,
                'kode_barang'     => $d->barang?->kode,
                'nama_barang'     => $d->barang?->nama_barang ?? '-',
                'satuan'          => $d->barang?->uom,
                'supplier_gudang' => $d->barang?->supplier?->nama_lengkap,
                'qty_diminta'     => (int) ($d->jumlah_diminta ?? $d->jumlah),
                // Referensi untuk pembuatan PO di SIS: harga master barang & kode PO jenis barangnya
                'harga'           => $d->barang?->price !== null ? (float) $d->barang->price : null,
                'jenis_barang'    => $d->barang?->jenis?->jenis_barang,
                'kode_po'         => $d->barang?->jenis?->kode_po ?: null,
            ])->values()->all(),
        ]);
    }

    /**
     * Antrekan qty diterima terbaru per item. Dipanggil setiap status_control dihitung ulang.
     */
    public function kirimProgress(PbIn $pb): void
    {
        if (! $pb->uuid) {
            return;
        }

        $this->antrekan('pb.progress', $pb, [
            'uuid'           => $pb->uuid,
            'status_control' => $pb->status_control,
            'items'          => $pb->details()->whereNotNull('uuid')->get(['uuid', 'qty_diterima'])
                ->map(fn ($d) => ['uuid' => $d->uuid, 'qty_diterima' => (int) $d->qty_diterima])
                ->values()->all(),
        ]);
    }

    /**
     * Antrekan qty diterima per item surat jalan supplier (hasil Scan SJ, atau koreksi lewat menu Barang Masuk).
     */
    public function kirimPenerimaanSj(SupplierDelivery $sj): void
    {
        $sj->loadMissing('items', 'receivedBy');

        $this->antrekan('delivery.received', null, [
            'uuid'           => $sj->uuid,
            'tanggal_terima' => $sj->received_at?->toIso8601String(),
            'diterima_oleh'  => $sj->receivedBy?->name,
            'items'          => $sj->items->map(fn ($item) => ['uuid' => $item->uuid, 'qty_terima' => (int) $item->qty_terima])
                ->values()->all(),
        ]);
    }

    private function antrekan(string $type, ?PbIn $pb, array $payload): void
    {
        DB::table('sync_outbox')->insert([
            'uuid'       => (string) Str::uuid(),
            'type'       => $type,
            'pb_in_id'   => $pb?->id,
            'payload'    => json_encode($payload),
            'status'     => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Coba kirim langsung setelah transaksi selesai; kalau gagal, scheduler yang mengulang
        DB::afterCommit(function () {
            try {
                $this->push();
            } catch (Throwable $e) {
                Log::info('Kirim langsung ke invoice gagal, akan diulang scheduler: ' . $e->getMessage());
            }
        });
    }

    /* ---------- Kirim & ambil ---------- */

    /**
     * Kirim & ambil sekarang juga, dibatasi sekali per 10 detik untuk seluruh pengguna.
     * Dipanggil saat halaman PB terbuka (wire:poll) supaya persetujuan Manager langsung tampil
     * meski scheduler belum jalan. Gagal koneksi diabaikan; scheduler yang mengulang.
     */
    public function sinkronSekarang(): void
    {
        if (! self::aktif() || ! Cache::add('invoice-sync-sekarang', true, 10)) {
            return;
        }

        try {
            $this->push();
            $this->pull();
        } catch (Throwable $e) {
            Log::info('Sinkron langsung dengan invoice gagal: ' . $e->getMessage());
        }
    }

    /**
     * Kirim event yang belum terkirim (urut sesuai pembuatan). Mengembalikan jumlah yang berhasil.
     */
    public function push(): int
    {
        if (! self::aktif()) {
            return 0;
        }

        $events = DB::table('sync_outbox')->where('status', '!=', 'sent')->orderBy('id')->limit(100)->get();
        if ($events->isEmpty()) {
            return 0;
        }

        try {
            $response = $this->http()->post(config('sync.invoice_url') . '/api/sync/events', [
                'events' => $events->map(fn ($e) => [
                    'uuid'    => $e->uuid,
                    'type'    => $e->type,
                    'payload' => json_decode($e->payload, true),
                ])->values()->all(),
            ])->throw();
        } catch (Throwable $e) {
            // Gagal koneksi: semua tetap antre, catat errornya
            DB::table('sync_outbox')->whereIn('id', $events->pluck('id'))->update([
                'attempts'   => DB::raw('attempts + 1'),
                'last_error' => Str::limit($e->getMessage(), 1000),
                'updated_at' => now(),
            ]);
            $this->tandaiPb($events, fn () => ['sync_error' => 'Tidak terhubung ke sistem invoice: ' . Str::limit($e->getMessage(), 200)]);
            throw $e;
        }

        $hasil = collect($response->json('results', []))->keyBy('uuid');
        $berhasil = 0;

        foreach ($events as $event) {
            $r = $hasil->get($event->uuid);
            $ok = (bool) ($r['ok'] ?? false);
            $berhasil += $ok ? 1 : 0;

            DB::table('sync_outbox')->where('id', $event->id)->update([
                'status'     => $ok ? 'sent' : 'failed',
                'attempts'   => DB::raw('attempts + 1'),
                'last_error' => $ok ? null : Str::limit($r['error'] ?? 'Tidak ada respon untuk event ini', 1000),
                'sent_at'    => $ok ? now() : null,
                'updated_at' => now(),
            ]);

            if ($event->type === 'pb.submitted' && $event->pb_in_id) {
                PbIn::whereKey($event->pb_in_id)->update($ok
                    ? ['sync_status' => 'terkirim', 'sync_error' => null, 'synced_at' => now()]
                    : ['sync_status' => 'gagal', 'sync_error' => Str::limit($r['error'] ?? 'Gagal diproses sistem invoice', 1000)]);
            }
        }

        return $berhasil;
    }

    /**
     * Ambil & terapkan perubahan dari invoice. Mengembalikan jumlah perubahan yang diterapkan.
     */
    public function pull(): int
    {
        if (! self::aktif()) {
            return 0;
        }

        $jumlah = 0;

        // Ulangi sampai habis (per 100 perubahan)
        do {
            $after = (int) DB::table('sync_state')->where('key', 'invoice_changes_after')->value('value');

            $changes = $this->http()
                ->get(config('sync.invoice_url') . '/api/sync/changes', ['after' => $after])
                ->throw()
                ->json('changes', []);

            foreach ($changes as $change) {
                // Setiap perubahan berisi kondisi lengkap, jadi aman diterapkan ulang bila proses terhenti di tengah
                try {
                    match ($change['type']) {
                        'pb.updated'         => DB::transaction(fn () => $this->terapkanPbUpdated($change['payload'])),
                        'delivery.created'   => DB::transaction(fn () => app(SupplierDeliveryService::class)->simpanDariInvoice($change['payload'])),
                        'delivery.cancelled' => app(SupplierDeliveryService::class)->batalDariInvoice($change['payload']),
                        default              => null,
                    };
                } catch (Throwable $e) {
                    // Satu perubahan rusak tidak boleh menghentikan antrean
                    Log::warning('Perubahan dari invoice gagal diterapkan', ['id' => $change['id'], 'error' => $e->getMessage()]);
                }

                DB::table('sync_state')->updateOrInsert(
                    ['key' => 'invoice_changes_after'],
                    ['value' => (string) $change['id'], 'updated_at' => now()]
                );
                $jumlah++;
            }
        } while (count($changes) === 100);

        return $jumlah;
    }

    /**
     * Ambil semua surat jalan yang belum diterima dari invoice (GET /api/sync/deliveries).
     * Untuk SJ yang terlewat pull() karena dibuat sebelum gudang mengenal event delivery.*.
     */
    public function ambilSjTerbuka(): int
    {
        if (! self::aktif()) {
            return 0;
        }

        $daftar = $this->http()->get(config('sync.invoice_url') . '/api/sync/deliveries')->throw()->json('deliveries', []);
        $layanan = app(SupplierDeliveryService::class);

        foreach ($daftar as $sj) {
            $sj['status'] === 'cancelled'
                ? $layanan->batalDariInvoice($sj)
                : DB::transaction(fn () => $layanan->simpanDariInvoice($sj));
        }

        return count($daftar);
    }

    private function terapkanPbUpdated(array $data): void
    {
        $pb = PbIn::where('uuid', $data['uuid'])->lockForUpdate()->first();
        if (! $pb) {
            Log::warning('PB dari invoice tidak ditemukan di gudang', ['uuid' => $data['uuid']]);
            return;
        }

        $stamp = ['approved_by' => null, 'approved_at' => isset($data['approved_at']) ? \Carbon\Carbon::parse($data['approved_at']) : null];

        foreach ($data['items'] as $item) {
            $detail = PbDetail::where('pb_in_id', $pb->id)->where('uuid', $item['uuid'])->first();
            if (! $detail) {
                continue;
            }

            $status = match ($item['status']) {
                'approved' => 'approved',
                'rejected' => 'rejected',
                default    => 'pending',
            };

            $detail->status = $status;
            $detail->no_po = $item['no_po'] ?? null;
            $detail->approved_at = $status !== 'pending' ? $stamp['approved_at'] : null;
            // Qty yang disetujui manager menjadi qty acuan penerimaan barang (jumlah_diminta menyimpan qty awal)
            if ($status === 'approved' && ! empty($item['qty_disetujui'])) {
                $detail->jumlah = (int) $item['qty_disetujui'];
            }
            $detail->save();
        }

        $status = match ($data['status']) {
            'approved', 'partial', 'closed' => 'approved',
            'rejected' => 'rejected',
            default    => 'pending',
        };

        $pb->status = $status;
        $pb->approved_at = $stamp['approved_at'];
        if ($status === 'approved' && ! $pb->status_control) {
            $pb->status_control = 'open';
        }
        $pb->save();

        // keterangan diisi otomatis dari status oleh model; ganti dengan info dari manager
        $oleh = $data['approved_by'] ?? 'Manager';
        $keterangan = match ($status) {
            'approved' => "Approved by {$oleh} (SIS)",
            'rejected' => "Rejected by {$oleh}" . (! empty($data['catatan_manager']) ? ': ' . $data['catatan_manager'] : ''),
            default    => 'Waiting for Manager approval',
        };
        $pb->update(['keterangan' => Str::limit($keterangan, 250)]);

        if ($status === 'approved') {
            $pb->refresh()->updateStatusControl();
        }
    }

    private function http()
    {
        return Http::withToken((string) config('sync.token'))
            ->acceptJson()
            ->timeout(config('sync.timeout'))
            ->connectTimeout(5);
    }

    private function tandaiPb($events, callable $data): void
    {
        $pbIds = $events->where('type', 'pb.submitted')->pluck('pb_in_id')->filter();
        if ($pbIds->isNotEmpty()) {
            PbIn::whereIn('id', $pbIds)->where('sync_status', '!=', 'terkirim')->update($data());
        }
    }
}
