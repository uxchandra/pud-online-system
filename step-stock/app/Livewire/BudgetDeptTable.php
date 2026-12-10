<?php

namespace App\Livewire;

use App\Models\Department;
use App\Models\DepartmentBudget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Livewire\WithPagination;

class BudgetDeptTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $perPage = 10;

    // Form tambah / edit satu budget
    public $budgetId = null;
    public $department_id = '';
    public $departmentNama = '';
    public $saldo_awal = '';
    public $periode = '';
    public $oldSaldoAwal = 0;
    public $oldSaldoSisa = 0;

    // Set All: buat baru untuk semua department
    public $allSaldoAwal = '';
    public $allPeriode = '';

    // Set All: update semua budget yang ada
    public $updSaldoAwal = '';
    public $updPeriode = '';
    public $updType = 'proportional';

    protected $messages = [
        'department_id.required' => 'Department wajib dipilih!',
        'required'               => 'Wajib diisi!',
        'numeric'                => 'Harus berupa angka!',
        'min'                    => 'Tidak boleh minus!',
        'max'                    => 'Maksimal :max karakter!',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    /** "1.500.000" (format input) -> 1500000 */
    private function angka($value): ?float
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $value = str_replace(['.', ','], ['', '.'], $value);

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * Validasi nilai yang sudah diparsing (bukan properti mentahnya). Error lama dibersihkan dulu,
     * karena Validator manual tidak membersihkan error bag komponen seperti $this->validate().
     */
    private function validasi(array $data, array $rules): void
    {
        $this->resetValidation();
        Validator::make($data, $rules, $this->messages)->validate();
    }

    private function rupiah($value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    // ---------- Tambah / Edit ----------

    public function create()
    {
        $this->resetForm();
        $this->dispatch('budget-modal', modal: 'form', action: 'show');
    }

    public function edit($id)
    {
        $this->resetForm();

        $budget = DepartmentBudget::with('department')->findOrFail($id);
        $this->budgetId       = $budget->id;
        $this->departmentNama = $budget->department->nama_departemen ?? '-';
        $this->saldo_awal     = $this->rupiah($budget->saldo_awal);
        $this->periode        = $budget->periode;
        $this->oldSaldoAwal   = (float) $budget->saldo_awal;
        $this->oldSaldoSisa   = (float) $budget->saldo_sisa;

        $this->dispatch('budget-modal', modal: 'form', action: 'show');
    }

    public function save()
    {
        $data = [
            'department_id' => $this->department_id,
            'saldo_awal'    => $this->angka($this->saldo_awal),
            'periode'       => $this->periode,
        ];

        $rules = [
            'saldo_awal' => 'required|numeric|min:0',
            'periode'    => 'required|string|max:20',
        ];
        if (! $this->budgetId) {
            $rules['department_id'] = 'required|exists:departments,id';
        }

        $this->validasi($data, $rules);

        if ($this->budgetId) {
            // Saldo sisa ikut menyesuaikan dengan persentase sisa yang sama
            $budget = DepartmentBudget::findOrFail($this->budgetId);
            $persen = $budget->saldo_awal > 0 ? ($budget->saldo_sisa / $budget->saldo_awal) * 100 : 100;
            $newSaldoSisa = ($data['saldo_awal'] * $persen) / 100;

            $html = 'Saldo Awal: ' . $this->rupiah($budget->saldo_awal) . ' &rarr; ' . $this->rupiah($data['saldo_awal']) . '<br>'
                  . 'Saldo Sisa: ' . $this->rupiah($budget->saldo_sisa) . ' &rarr; ' . $this->rupiah($newSaldoSisa) . '<br>'
                  . 'Persentase: ' . round($persen, 2) . '%';

            $budget->update([
                'saldo_awal' => $data['saldo_awal'],
                'saldo_sisa' => $newSaldoSisa,
                'periode'    => $data['periode'],
            ]);

            $this->notify('Budget Updated!', $html);
        } else {
            DepartmentBudget::create([
                'department_id' => $data['department_id'],
                'saldo_awal'    => $data['saldo_awal'],
                'saldo_sisa'    => $data['saldo_awal'],
                'periode'       => $data['periode'],
            ]);

            $this->notify('Budget berhasil ditambahkan');
        }

        $this->resetForm();
        $this->dispatch('budget-modal', modal: 'form', action: 'hide');
    }

    public function delete($id)
    {
        DepartmentBudget::findOrFail($id)->delete();

        $this->notify('Data Berhasil Dihapus!');
    }

    // ---------- Recalculate ----------

    public function recalculate($id)
    {
        $r = DepartmentBudget::with('department')->findOrFail($id)->recalculate();

        $this->notify('Budget Recalculated!',
            '<strong>' . e($r['department']) . '</strong><br>'
            . 'Saldo Awal: ' . $this->rupiah($r['saldo_awal']) . '<br>'
            . 'Total Spent: ' . $this->rupiah($r['total_spent']) . '<br>'
            . 'Saldo Sisa: ' . $this->rupiah($r['old_saldo_sisa']) . ' &rarr; ' . $this->rupiah($r['new_saldo_sisa']) . '<br>'
            . 'Selisih: ' . $this->rupiah($r['difference']));
    }

    public function recalculateAll()
    {
        $rows = DepartmentBudget::with('department')->get()->map(function ($budget) {
            $r = $budget->recalculate();
            $warna = $r['difference'] > 0 ? 'green' : ($r['difference'] < 0 ? 'red' : 'black');

            return e($r['department']) . ': <span style="color: ' . $warna . '">'
                . ($r['difference'] > 0 ? '+' : '') . $this->rupiah($r['difference']) . '</span>';
        });

        $this->notify('All Budgets Recalculated!', '<strong>Hasil Recalculation:</strong><br>' . $rows->implode('<br>'), 10000);
    }

    // ---------- Set All ----------

    public function openSetAll()
    {
        $this->reset(['allSaldoAwal', 'allPeriode', 'updSaldoAwal', 'updPeriode', 'updType']);
        $this->resetValidation();
    }

    public function createAll()
    {
        $data = ['allSaldoAwal' => $this->angka($this->allSaldoAwal), 'allPeriode' => $this->allPeriode];
        $this->validasi($data, [
            'allSaldoAwal' => 'required|numeric|min:0',
            'allPeriode'   => 'required|string|max:20',
        ]);

        $departments = Department::all();
        if ($departments->isEmpty()) {
            $this->notify('Tidak ada department ditemukan', null, 3000, 'error');
            return;
        }

        DB::transaction(function () use ($departments, $data) {
            // Budget lama untuk periode yang sama diganti
            DepartmentBudget::where('periode', $data['allPeriode'])->delete();

            foreach ($departments as $department) {
                DepartmentBudget::create([
                    'department_id' => $department->id,
                    'saldo_awal'    => $data['allSaldoAwal'],
                    'saldo_sisa'    => $data['allSaldoAwal'],
                    'periode'       => $data['allPeriode'],
                ]);
            }
        });

        $this->dispatch('budget-modal', modal: 'setAll', action: 'hide');
        $this->notify('Budget untuk semua department berhasil diatur');
    }

    public function updateAll()
    {
        $data = [
            'updSaldoAwal' => $this->angka($this->updSaldoAwal),
            'updPeriode'   => $this->updPeriode,
            'updType'      => $this->updType,
        ];
        $this->validasi($data, [
            'updSaldoAwal' => 'required|numeric|min:0',
            'updPeriode'   => 'required|string|max:20',
            'updType'      => 'required|in:proportional,fixed',
        ]);

        $budgets = DepartmentBudget::with('department')->get();
        if ($budgets->isEmpty()) {
            $this->notify('Tidak ada budget ditemukan', null, 3000, 'error');
            return;
        }

        $newSaldoAwal = $data['updSaldoAwal'];
        $detail = [];

        DB::transaction(function () use ($budgets, $data, $newSaldoAwal, &$detail) {
            foreach ($budgets as $budget) {
                $oldPersen = $budget->saldo_awal > 0 ? ($budget->saldo_sisa / $budget->saldo_awal) * 100 : 0;

                $newSaldoSisa = $data['updType'] === 'proportional'
                    ? ($newSaldoAwal * ($budget->saldo_awal > 0 ? $oldPersen : 100)) / 100 // pertahankan persentase sisa
                    : $newSaldoAwal;                                                        // fresh start

                $budget->update([
                    'saldo_awal' => $newSaldoAwal,
                    'saldo_sisa' => $newSaldoSisa,
                    'periode'    => $data['updPeriode'],
                ]);

                $newPersen = $newSaldoAwal > 0 ? ($newSaldoSisa / $newSaldoAwal) * 100 : 0;
                $detail[] = e($budget->department->kode ?? '-') . ': ' . round($oldPersen, 2) . '% &rarr; ' . round($newPersen, 2) . '%';
            }
        });

        $html = '<strong>Update Type:</strong> ' . ($data['updType'] === 'proportional' ? 'Proportional' : 'Fresh Start') . '<br>'
              . '<strong>Departments Updated:</strong> ' . count($detail) . '<br><br>'
              . '<strong>Details:</strong><br>' . implode('<br>', array_slice($detail, 0, 5))
              . (count($detail) > 5 ? '<br>... dan ' . (count($detail) - 5) . ' department lainnya' : '');

        $this->dispatch('budget-modal', modal: 'setAll', action: 'hide');
        $this->notify('All Budgets Updated!', $html, 8000);
    }

    // ---------- Helpers ----------

    private function notify(string $title, ?string $html = null, int $timer = 3000, string $icon = 'success')
    {
        $this->dispatch('budget-notify', title: $title, html: $html, timer: $timer, icon: $icon);
    }

    private function resetForm()
    {
        $this->reset(['budgetId', 'department_id', 'departmentNama', 'saldo_awal', 'periode', 'oldSaldoAwal', 'oldSaldoSisa']);
        $this->resetValidation();
    }

    public function render()
    {
        $budgets = DepartmentBudget::with('department')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('periode', 'like', '%' . $this->search . '%')
                      ->orWhereHas('department', function ($d) {
                          $d->where('kode', 'like', '%' . $this->search . '%')
                            ->orWhere('nama_departemen', 'like', '%' . $this->search . '%');
                      });
                });
            })
            ->orderBy('id')
            ->paginate($this->perPage);

        return view('livewire.budget-dept-table', [
            'budgets'     => $budgets,
            'departments' => Department::orderBy('nama_departemen')->get(['id', 'nama_departemen']),
        ]);
    }
}
