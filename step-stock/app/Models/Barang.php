<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\Models\Activity;
use App\Traits\BatchLogging;

class Barang extends Model
{
    use HasFactory, LogsActivity, BatchLogging;

    // Flag untuk mengontrol activity logging
    public static $disableActivityLogging = false;

    public function getActivitylogOptions(): LogOptions
    {
        // Skip logging jika sedang dalam mode batch operation atau disabled
        if (static::isBatchOperation() || static::$disableActivityLogging) {
            return LogOptions::defaults()
                ->logOnly([])  // Don't log any attributes
                ->dontSubmitEmptyLogs();
        }

        return LogOptions::defaults()
            ->logOnly(['kode', 'nama_barang', 'nama_barang_apb', 'subkategori', 'jenis_id', 'size', 'stok_minimum', 'stok_maximum', 'stok', 'supplier_id', 'price', 'address', 'uom', 'gambar']) // Tambahkan 'gambar' dan field lainnya
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $eventName) => match($eventName) {
                'created' => "Menambahkan barang baru: {$this->nama_barang}",
                'updated' => "Mengubah data barang: {$this->nama_barang}",
                'deleted' => "Menghapus barang: {$this->nama_barang}",
                default => $eventName
            })
            ->useAttributeRawValues(['stok']); // Untuk tracking stok changes
    }

    protected static function booted()
    {
        // Override logging behavior
        static::updating(function ($barang) {
            if (static::$disableActivityLogging) {
                // Disable activity logging sementara
                $barang->disableLogging();
            }
        });

        // Event listener untuk set event_type setelah activity log dibuat
        static::created(function ($barang) {
            if (!static::$disableActivityLogging && !static::isBatchOperation()) {
                static::setEventTypeForLatestActivity('data-barang');
            }
        });

        static::updated(function ($barang) {
            if (!static::$disableActivityLogging && !static::isBatchOperation()) {
                static::setEventTypeForLatestActivity('data-barang');
            }
        });

        static::deleted(function ($barang) {
            if (!static::$disableActivityLogging && !static::isBatchOperation()) {
                static::setEventTypeForLatestActivity('data-barang');
            }
        });
    }

    // Helper method untuk set event_type pada activity terbaru
    private static function setEventTypeForLatestActivity($eventType)
    {
        // Ambil activities terbaru untuk model Barang yang belum ada event_type
        $latestActivities = Activity::where('subject_type', 'App\Models\Barang')
            ->whereNull('event_type')
            ->latest()
            ->limit(5) // Ambil 5 terbaru untuk handle case multiple logs
            ->get();
            
        foreach ($latestActivities as $activity) {
            $activity->event_type = $eventType;
            $activity->save();
        }
    }

    // Method untuk disable logging sementara
    public static function withoutActivityLogging($callback)
    {
        static::$disableActivityLogging = true;
        $result = $callback();
        static::$disableActivityLogging = false;
        return $result;
    }

    protected $fillable = [
        'kode',
        'gambar',
        'status',
        'nama_barang',
        'nama_barang_apb',
        'jenis_id',
        'subkategori',
        'size',
        'stok_minimum',
        'stok_maximum',
        'stok',
        'supplier_id',
        'price',
        'uom',
        'address',
    ];
    
    protected $guarded = ['id'];
    protected $ignoreChangedAttributes = ['updated_at', 'stok_terpesan'];

    public function jenis()
    {
        return $this->belongsTo(Jenis::class, 'jenis_id');
    }

    public function barangMasuk()
    {
        return $this->hasMany(BarangMasuk::class);
    }

    public function getStokTersediaAttribute()
    {
        return $this->stok - ($this->stok_terpesan ?? 0);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
    
    // Tambahkan relasi ke PbDetail
    public function pbDetails()
    {
        return $this->hasMany(PbDetail::class, 'barang_id');
    }
    
    // Method untuk mengecek apakah barang memiliki PB aktif (transaksi TERAKHIR)
    public function getHasActivePbAttribute()
    {
        return $this->pbDetails()
            ->whereHas('pbIn', function($query) {
                $query->whereIn('status', ['pending', 'approved']);
            })
            ->latest('created_at') // Ambil yang terakhir
            ->exists();
    }

    public function barangNgs(): HasMany
    {
        return $this->hasMany(BarangNg::class, 'barang_id');
    }

    /**
     * Accessor untuk total qty NG
     */
    public function getTotalQtyNgAttribute(): int
    {
        return $this->barangNgs()->sum('qty');
    }
}