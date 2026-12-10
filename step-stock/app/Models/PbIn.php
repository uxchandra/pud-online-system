<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PbIn extends Model
{
    use HasFactory;

    protected $table = 'pb_in'; // sesuai tabel yang lo buat
    protected $fillable = [
        'nomor_pb',
        'tanggal_pengajuan',
        'catatan',
        'status',
        'keterangan',
        'created_by',
        'approved_by',
        'approved_at',
        'status_control',
        'closed_at',
        'uuid',
        'sync_status',
        'sync_error',
        'synced_at',
    ];

    protected $dates = [
        'tanggal_pengajuan',
        'approved_at',
        'closed_at',
    ];

    protected $casts = [
        'closed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Catat kapan PB ditutup (penerimaan lengkap, Control PB, atau force close);
        // kosongkan lagi bila PB dibuka kembali.
        static::saving(function (PbIn $pb) {
            if ($pb->isDirty('status_control')) {
                $pb->closed_at = $pb->status_control === 'closed' ? ($pb->closed_at ?? now()) : null;
            }
        });
    }

    public function details()
    {
        return $this->hasMany(PbDetail::class , 'pb_in_id');
    }

    /**
     * Sesuaikan qty_diterima PB saat barang masuk miliknya diedit/dihapus, lalu hitung ulang status_control.
     * Pakai selisih (bukan hitung ulang total dari barang masuk) karena banyak qty_diterima lama
     * yang tercatat tanpa transaksi barang masuk.
     *
     * @param  array<int, int>  $selisih  [barang_id => perubahan qty], mis. [12 => -5]
     * @param  string|null  $nomorSuratJalan  barang masuk hasil Scan SJ supplier: qty diterima SJ ikut dihitung ulang
     */
    public static function sesuaikanDiterima(?int $pbInId, array $selisih, ?string $nomorSuratJalan = null): ?self
    {
        app(\App\Services\SupplierDeliveryService::class)->hitungUlang($nomorSuratJalan);

        $pb = $pbInId ? static::find($pbInId) : null;
        if (!$pb) {
            return null;
        }

        foreach ($selisih as $barangId => $qty) {
            if ((int) $qty === 0) {
                continue;
            }

            $detail = $pb->details()->where('barang_id', $barangId)->orderByRaw("status = 'approved' desc")->first();
            if ($detail) {
                $detail->update(['qty_diterima' => max(0, (int) $detail->qty_diterima + (int) $qty)]);
            }
        }

        $pb->updateStatusControl();

        return $pb;
    }

    /**
     * Hitung ulang status_control berdasarkan qty_diterima vs jumlah item.
     * open     = belum ada yang diterima
     * partial  = sebagian sudah diterima
     * closed   = semua sudah terpenuhi
     */
    public function updateStatusControl(): void
    {
        $details = $this->details()->where('status', 'approved')->get();

        if ($details->isEmpty()) {
            return;
        }

        $adaYangDiterima = $details->contains(fn ($d) => $d->qty_diterima > 0);
        $semuaTerpenuhi = $details->every(fn ($d) => $d->qty_diterima >= $d->jumlah);

        if (!$adaYangDiterima) {
            $statusControl = 'open';
        }
        elseif (!$semuaTerpenuhi) {
            $statusControl = 'partial';
        }
        else {
            $statusControl = 'closed';
        }

        $this->update(['status_control' => $statusControl]);

        // PB alur baru: laporkan qty diterima terbaru ke sistem invoice
        app(\App\Services\InvoiceSync::class)->kirimProgress($this);
    }

    public static function getKeteranganControl(string $statusControl): string
    {
        return match ($statusControl) {
                'open' => 'Waiting for delivery',
                'partial' => 'Partially received',
                'closed' => 'Fully received',
                default => '-',
            };
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class , 'supplier_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class , 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class , 'approved_by');
    }

    // Purchase Orders yang dibuat dari PB ini
    public function purchaseOrders()
    {
        return $this->hasManyThrough(
            PurchaseOrder::class ,
            PbDetail::class ,
            'pb_in_id', // Foreign key on pb_detail table
            'id', // Foreign key on purchase_orders table  
            'id', // Local key on pb_in table
            'id' // Local key on pb_detail table
        )->through('poDetails');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($pb) {
            $pb->keterangan = static::getKeteranganByStatus($pb->status);
        });

        static::updating(function ($pb) {
            if ($pb->isDirty('status')) {
                $pb->keterangan = static::getKeteranganByStatus($pb->status);
            }
        });
    }

    protected static function getKeteranganByStatus($status)
    {
        return match ($status) {
                'pending' => 'Waiting for Manager approval',
                'approved' => 'Ready for Purchase Order',
                'rejected' => 'Request rejected',
            };
    }

    public function getRomanMonth($date)
    {
        $months = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];

        $month = \Carbon\Carbon::parse($date)->month;
        return $months[$month];
    }
}