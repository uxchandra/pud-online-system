<?php

namespace App\Livewire;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

class ActivityLogTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // event_type => [label, warna badge]
    public const MODUL = [
        'barang-masuk'  => ['Barang Masuk', 'green'],
        'barang-keluar' => ['Barang Keluar', 'orange'],
        'data-barang'   => ['Data Barang', 'azure'],
        'orders'        => ['Orders', 'blue'],
    ];

    public $search = '';
    public $perPage = 25;
    public $modul = '';

    // Isi form tanggal; baru berlaku setelah tombol Terapkan
    public $tanggalMulai = '';
    public $tanggalSelesai = '';
    public $filterMulai = '';
    public $filterSelesai = '';

    public $detailId = null;

    // Hanya untuk superadmin (menu juga hanya tampil untuk superadmin)
    public function boot()
    {
        abort_unless(auth()->user()?->role?->role === 'superadmin', 403);
    }

    public function updated($property)
    {
        if (in_array($property, ['search', 'perPage', 'modul'])) {
            $this->resetPage();
        }
    }

    public function terapkanFilter()
    {
        $this->resetErrorBag();
        if ($this->tanggalMulai && $this->tanggalSelesai) {
            if ($this->tanggalMulai > $this->tanggalSelesai) {
                $this->addError('tanggalMulai', 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
                return;
            }
            if (now()->parse($this->tanggalMulai)->diffInDays(now()->parse($this->tanggalSelesai)) > 365) {
                $this->addError('tanggalMulai', 'Range tanggal maksimal 1 tahun.');
                return;
            }
        }
        $this->filterMulai = $this->tanggalMulai;
        $this->filterSelesai = $this->tanggalSelesai;
        $this->resetPage();
    }

    public function resetFilter()
    {
        $this->reset('tanggalMulai', 'tanggalSelesai', 'filterMulai', 'filterSelesai', 'search', 'modul');
        $this->resetErrorBag();
        $this->resetPage();
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    // Apakah aktivitas punya detail perubahan untuk ditampilkan (sama dengan aturan lama)
    public static function punyaDetail(Activity $a): bool
    {
        $event = $a->event_type ?? 'general';
        $hapusDataBarang = $event === 'data-barang' && str_contains(strtolower($a->description), 'menghapus');

        return !$hapusDataBarang && (
            in_array($event, ['barang-masuk', 'barang-keluar', 'orders', 'data-barang'], true)
            || isset($a->changes['attributes'])
        );
    }

    // Keterangan jumlah item di bawah deskripsi
    public static function ringkasanItem(Activity $a): ?string
    {
        $p = $a->properties;
        return match (true) {
            isset($p['item_count'])     => $p['item_count'] . ' item',
            isset($p['change_count'])   => $p['change_count'] . ' item diubah',
            isset($p['deleted_item'])   => '1 item dihapus',
            isset($p['items_changed'])  => count($p['items_changed']) . ' item',
            isset($p['returned_items']) => count($p['returned_items']) . ' item',
            default => null,
        };
    }

    public function render()
    {
        $query = Activity::with('causer')->orderByDesc('created_at')->orderByDesc('id');

        if ($this->filterMulai) {
            $query->whereDate('created_at', '>=', $this->filterMulai);
        }
        if ($this->filterSelesai) {
            $query->whereDate('created_at', '<=', $this->filterSelesai);
        }
        if ($this->modul === 'general') {
            $query->where(fn ($q) => $q->whereNull('event_type')->orWhereNotIn('event_type', array_keys(self::MODUL)));
        } elseif ($this->modul !== '') {
            $query->where('event_type', $this->modul);
        }

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")
                ->orWhereIn('causer_id', User::where('name', 'like', "%{$search}%")->select('id')));
        }

        return view('livewire.activity-log-table', [
            'activities' => $query->paginate($this->perPage),
            'detail'     => $this->detailId ? Activity::with('causer')->find($this->detailId) : null,
        ]);
    }
}
