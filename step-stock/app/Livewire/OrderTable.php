<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;
use Livewire\Component;
use Livewire\WithPagination;

class OrderTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;
    public $statusFilter = '';

    // Modal detail & approve
    public $detailId = null;
    public $approveId = null;

    // Interval polling (ms) per role: makin sering perlu bertindak, makin cepat
    private const POLLING = [
        'kepala gudang' => 5000,
        'admin gudang'  => 7000,
        'admin scanner' => 8000,
        'kepala divisi' => 15000,
        'admin divisi'  => 20000,
    ];

    private const BULAN = [
        'januari' => '01', 'jan' => '01', 'februari' => '02', 'feb' => '02', 'maret' => '03', 'mar' => '03',
        'april' => '04', 'apr' => '04', 'mei' => '05', 'may' => '05', 'juni' => '06', 'jun' => '06',
        'juli' => '07', 'jul' => '07', 'agustus' => '08', 'agt' => '08', 'aug' => '08',
        'september' => '09', 'sep' => '09', 'oktober' => '10', 'okt' => '10', 'oct' => '10',
        'november' => '11', 'nov' => '11', 'desember' => '12', 'des' => '12', 'dec' => '12',
    ];

    public function updating($property)
    {
        if (in_array($property, ['search', 'perPage', 'statusFilter'])) {
            $this->resetPage();
        }
    }

    private function role(): string
    {
        return Auth::user()->role->role;
    }

    /**
     * Order yang boleh dilihat role ini (tanpa filter pencarian/status).
     */
    private function visibleOrders()
    {
        $user = Auth::user();
        $role = $this->role();
        $query = Order::query();
        $rejectedToday = fn ($q) => $q->where('status', 'Rejected')->whereDate('updated_at', today());

        if (in_array($role, ['admin divisi', 'kepala divisi'])) {
            // Tidak punya menu history, jadi semua status (termasuk Completed & Rejected) terlihat
            if ($ids = OrderService::userDepartmentIds($user)) {
                $query->whereIn('department_id', $ids);
            }
        } elseif ($role === 'kepala gudang') {
            $query->where(function ($q) use ($rejectedToday) {
                $q->whereIn('status', ['Approved by Kadiv', 'Approved by Kagud', 'Ready'])
                    // Pending dari department yang langsung ke kepala gudang
                    ->orWhere(fn ($p) => $p->where('status', 'Pending')
                        ->whereHas('department', fn ($d) => $d->whereIn('kode', OrderService::BYPASS_DEPARTMENTS)))
                    ->orWhere($rejectedToday);
            })->where('status', '!=', 'Completed');
        } elseif ($role === 'admin gudang') {
            $query->where(fn ($q) => $q->whereIn('status', ['Approved by Kadiv', 'Approved by Kagud', 'Ready'])->orWhere($rejectedToday))
                ->where('status', '!=', 'Completed');
        } elseif ($role === 'admin scanner') {
            $query->where('status', 'Approved by Kagud');
        } elseif ($role === 'superadmin') {
            $query->where(fn ($q) => $q->whereNotIn('status', ['Completed', 'Rejected'])->orWhere($rejectedToday))
                ->where('status', '!=', 'Completed');
        }

        return $query;
    }

    /**
     * Penanda perubahan data untuk polling: tabel baru di-render ulang kalau nilainya berubah.
     */
    #[Renderless]
    public function versi()
    {
        $row = $this->visibleOrders()->toBase()->selectRaw('COUNT(*) as n, MAX(updated_at) as t')->first();
        return $row->n . '|' . $row->t;
    }

    public function showDetail($id)
    {
        $this->detailId = $id;
    }

    public function openApprove($id)
    {
        $this->approveId = $id;
    }

    /**
     * @param  array  $approvedItems  id order_item yang disetujui (kepala gudang)
     * @param  array  $rejectReasons  [order_item_id => alasan] untuk item yang ditolak
     */
    public function approve($approvedItems = [], $rejectReasons = [])
    {
        $order = Order::with(['department', 'orderItems.barang'])->findOrFail($this->approveId);
        $result = app(OrderService::class)->approve($order, Auth::user(), (array) $approvedItems, (array) $rejectReasons);

        if ($result['type'] !== 'error') {
            $this->reset('approveId');
            $this->dispatch('order-modal', modal: 'approve', action: 'hide');
        }
        $this->dispatch('order-notify', icon: $result['type'], message: $result['message']);
    }

    public function delete($id)
    {
        $order = Order::with(['orderItems.barang', 'barangKeluar.items'])->findOrFail($id);

        if (!$this->canDelete($order)) {
            $this->dispatch('order-notify', icon: 'error', message: 'Anda tidak memiliki izin untuk menghapus order ini.');
            return;
        }

        $result = app(OrderService::class)->destroy($order);
        $this->dispatch('order-notify', icon: $result['type'], message: $result['message']);
    }

    public function complete($id)
    {
        if ($this->role() !== 'admin gudang') {
            $this->dispatch('order-notify', icon: 'error', message: 'Anda tidak memiliki izin untuk melakukan aksi ini.');
            return;
        }

        $result = app(OrderService::class)->complete(Order::findOrFail($id));
        $this->dispatch('order-notify', icon: $result['type'], message: $result['message']);
    }

    /**
     * Superadmin selalu boleh; admin/kepala divisi hanya order department-nya yang belum disetujui gudang.
     */
    private function canDelete(Order $order): bool
    {
        $role = $this->role();

        return $role === 'superadmin'
            || (in_array($role, ['admin divisi', 'kepala divisi'])
                && in_array($order->status, ['Pending', 'Approved by Kadiv'])
                && in_array($order->department_id, OrderService::userDepartmentIds(Auth::user())));
    }

    private function applySearch($query, string $search): void
    {
        $query->where(function ($q) use ($search) {
            $q->whereHas('department', fn ($d) => $d->where('nama_departemen', 'like', "%{$search}%")->orWhere('kode', 'like', "%{$search}%"))
                ->orWhere('status', 'like', "%{$search}%")
                ->orWhere('keterangan', 'like', "%{$search}%")
                ->orWhere('tanggal_order', 'like', "%{$search}%");

            // Tanggal dalam bahasa Indonesia, dicocokkan ke tanggal buat, order, dan approval
            $kolom = ['created_at', 'tanggal_order', 'tanggal_approve_kadiv', 'tanggal_approve_kagud'];
            $cocok = function (string $kondisi, array $nilai) use ($q, $kolom) {
                foreach ($kolom as $k) {
                    $q->orWhereRaw(str_replace('{k}', $k, $kondisi), $nilai);
                }
            };
            $kata = strtolower($search);

            if (preg_match('/^(20\d{2})$/', $kata)) {
                $cocok('YEAR({k}) = ?', [$kata]);
            }
            foreach (self::BULAN as $nama => $bulan) {
                if ($kata === $nama) {
                    $cocok('MONTH({k}) = ?', [$bulan]);
                } elseif (preg_match('/^' . $nama . '\s+(20\d{2})$/', $kata, $m)) {
                    $cocok('MONTH({k}) = ? AND YEAR({k}) = ?', [$bulan, $m[1]]);
                } elseif (preg_match('/^(\d{1,2})\s+' . $nama . '$/', $kata, $m)) {
                    $cocok('DAY({k}) = ? AND MONTH({k}) = ?', [$m[1], $bulan]);
                } elseif (preg_match('/^(\d{1,2})\s+' . $nama . '\s+(20\d{2})$/', $kata, $m)) {
                    $cocok('DAY({k}) = ? AND MONTH({k}) = ? AND YEAR({k}) = ?', [$m[1], $bulan, $m[2]]);
                }
            }
        });
    }

    public function render()
    {
        $user = Auth::user();
        $role = $this->role();
        $userDeptIds = OrderService::userDepartmentIds($user);

        $query = $this->visibleOrders()->with(['department:id,kode,nama_departemen'])->withCount('orderItems');

        if ($this->statusFilter !== '') {
            // Selain divisi, Completed & Rejected tidak bisa difilter (ada di history)
            if (in_array($role, ['admin divisi', 'kepala divisi']) || !in_array($this->statusFilter, ['Completed', 'Rejected'])) {
                $query->where('status', $this->statusFilter);
            }
        }

        if (trim($this->search) !== '') {
            $this->applySearch($query, trim($this->search));
        }

        // Yang perlu ditindak role ini diurutkan paling atas
        if ($role === 'admin gudang') {
            $query->orderByRaw("CASE WHEN status = 'Approved by Kagud' THEN 0 WHEN status = 'Approved by Kadiv' THEN 1 WHEN status = 'Ready' THEN 2 ELSE 3 END");
        } elseif ($role === 'kepala gudang') {
            $query->orderByRaw("CASE
                WHEN status = 'Pending' AND EXISTS (SELECT 1 FROM departments WHERE departments.id = orders.department_id AND departments.kode IN ('PUD', 'Jishuken')) THEN 0
                WHEN status = 'Approved by Kadiv' THEN 1
                WHEN status = 'Ready' THEN 2
                ELSE 3 END");
        }

        $orders = $query->orderBy('tanggal_order', 'desc')->orderBy('created_at', 'desc')->paginate($this->perPage);

        $userDepartments = $user->userDepartments ?? collect();

        return view('livewire.order-table', [
            'orders'               => $orders,
            'role'                 => $role,
            'userDeptIds'          => $userDeptIds,
            'showDepartmentColumn' => $userDepartments->count() > 1 || in_array($role, ['kepala gudang', 'admin gudang', 'superadmin']),
            'pollingMs'            => self::POLLING[$role] ?? 30000,
            // Patokan awal polling, supaya order yang masuk sebelum pengecekan pertama tetap terdeteksi
            'versiAwal'            => $this->versi(),
            'detailOrder'          => $this->detailId
                ? Order::with(['requester', 'department', 'orderItems.barang', 'approvedByKadiv', 'approvedByKagud'])->find($this->detailId)
                : null,
            'approveOrder'         => $this->approveId
                ? Order::with(['requester', 'department', 'orderItems.barang', 'approvedByKadiv', 'approvedByKagud'])->find($this->approveId)
                : null,
        ]);
    }
}
