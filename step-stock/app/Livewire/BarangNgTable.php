<?php

namespace App\Livewire;

use App\Models\BarangNg;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class BarangNgTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Modal detail
    public $detailId = null;

    private const BULAN = [
        'januari' => '01', 'februari' => '02', 'maret' => '03', 'april' => '04', 'mei' => '05', 'juni' => '06',
        'juli' => '07', 'agustus' => '08', 'september' => '09', 'oktober' => '10', 'november' => '11', 'desember' => '12',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    public function render()
    {
        $query = BarangNg::with(['barang:id,kode,nama_barang,size,uom,supplier_id', 'user:id,name']);

        if (trim($this->search) !== '') {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('barang', fn ($b) => $b->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama_barang', 'like', "%{$search}%")
                        ->orWhere('nama_barang_apb', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhere('qty', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('waktu_scan', 'like', "%{$search}%");

                // Tanggal dalam bahasa Indonesia: nama bulan, tahun, atau hari
                $kata = strtolower($search);
                foreach (self::BULAN as $nama => $bulan) {
                    if (str_contains($kata, $nama)) {
                        $q->orWhereRaw('MONTH(waktu_scan) = ?', [$bulan]);
                        break;
                    }
                }
                if (preg_match('/\b(20\d{2})\b/', $search, $m)) {
                    $q->orWhereRaw('YEAR(waktu_scan) = ?', [$m[1]]);
                }
                if (preg_match('/\b([1-9]|[12][0-9]|3[01])\b/', $search, $m)) {
                    $q->orWhereRaw('DAY(waktu_scan) = ?', [$m[1]]);
                }
            });
        }

        $barangNgs = $query->orderBy('waktu_scan', 'desc')->paginate($this->perPage);

        return view('livewire.barang-ng-table', [
            'barangNgs' => $barangNgs,
            'detail'    => $this->detailId ? BarangNg::with(['barang.supplier:id,nama', 'user:id,name'])->find($this->detailId) : null,
            'isScanner' => Auth::user()->role->role === 'admin scanner',
        ]);
    }
}
