<?php

namespace App\Livewire;

use App\Models\BarangKeluar;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class BarangKeluarTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Modal detail
    public $detailId = null;

    private const BULAN = [
        'januari' => '01', 'jan' => '01', 'februari' => '02', 'feb' => '02', 'maret' => '03', 'mar' => '03',
        'april' => '04', 'apr' => '04', 'mei' => '05', 'may' => '05', 'juni' => '06', 'jun' => '06',
        'juli' => '07', 'jul' => '07', 'agustus' => '08', 'agt' => '08', 'aug' => '08',
        'september' => '09', 'sep' => '09', 'oktober' => '10', 'okt' => '10', 'oct' => '10',
        'november' => '11', 'nov' => '11', 'desember' => '12', 'des' => '12', 'dec' => '12',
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

    /**
     * Pencarian kode departemen atau tanggal: "2024", "Mei", "Mei 2024", "12 Mei", "12 Mei 2024", "2024-05".
     */
    private function applySearch($query, string $search): void
    {
        $query->where(function ($q) use ($search) {
            $q->whereHas('order.department', fn ($d) => $d->where('kode', 'like', "%{$search}%"))
                ->orWhere('tanggal_keluar', 'like', "%{$search}%");

            $kata = strtolower($search);

            if (preg_match('/^(20\d{2})$/', $kata)) {
                $q->orWhereRaw('YEAR(tanggal_keluar) = ?', [$kata]);
            }

            foreach (self::BULAN as $nama => $bulan) {
                if ($kata === $nama) {
                    $q->orWhereRaw('MONTH(tanggal_keluar) = ?', [$bulan]);
                } elseif (preg_match('/^' . $nama . '\s+(20\d{2})$/', $kata, $m)) {
                    $q->orWhereRaw('MONTH(tanggal_keluar) = ? AND YEAR(tanggal_keluar) = ?', [$bulan, $m[1]]);
                } elseif (preg_match('/^(\d{1,2})\s+' . $nama . '$/', $kata, $m)) {
                    $q->orWhereRaw('DAY(tanggal_keluar) = ? AND MONTH(tanggal_keluar) = ?', [$m[1], $bulan]);
                } elseif (preg_match('/^(\d{1,2})\s+' . $nama . '\s+(20\d{2})$/', $kata, $m)) {
                    $q->orWhereRaw('DAY(tanggal_keluar) = ? AND MONTH(tanggal_keluar) = ? AND YEAR(tanggal_keluar) = ?', [$m[1], $bulan, $m[2]]);
                }
            }
        });
    }

    public function render()
    {
        $query = BarangKeluar::with(['user:id,name', 'order:id,department_id', 'order.department:id,kode,nama_departemen'])
            ->withCount('items')
            ->whereHas('items');

        if (trim($this->search) !== '') {
            $this->applySearch($query, trim($this->search));
        }

        $barangKeluar = $query->orderBy('id', 'desc')->paginate($this->perPage);

        return view('livewire.barang-keluar-table', [
            'barangKeluar' => $barangKeluar,
            'detail'       => $this->detailId ? BarangKeluar::with(['items.barang:id,kode,nama_barang,uom', 'user:id,name'])->find($this->detailId) : null,
            'isScanner'    => Auth::user()->role->role === 'admin scanner',
        ]);
    }
}
