<?php

namespace App\Livewire\Admin;

use App\Models\ApprovalFlow;
use App\Models\ApprovalFlowStep;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Alur approval per department (menu Data Master > Approval Flows), mengikuti SPOT.
 * Tahap diatur lewat modal; menyimpan menggantikan seluruh tahap lama, daftar kosong = alur dihapus.
 */
class ApprovalFlowList extends Component
{
    #[Url(except: '')]
    public string $search = '';

    public bool $formTerbuka = false;
    public ?int $departmentId = null;

    /** @var array<int, array{name: string, approver_id: string}> */
    public array $steps = [];

    public function atur(int $departmentId): void
    {
        $department = Department::findOrFail($departmentId);
        $flow = ApprovalFlow::with('steps')->where('department_id', $department->id)->first();

        // Department belum punya alur: mulai dari templat umum Checked -> Approved
        $this->steps = $flow && $flow->steps->isNotEmpty()
            ? $flow->steps->map(fn ($s) => ['name' => $s->name, 'approver_id' => $s->approver_id ? (string) $s->approver_id : ''])->all()
            : [['name' => 'Checked', 'approver_id' => ''], ['name' => 'Approved', 'approver_id' => '']];

        $this->departmentId = $department->id;
        $this->resetValidation();
        $this->formTerbuka = true;
    }

    public function tambahTahap(): void
    {
        if (count($this->steps) < ApprovalFlow::MAX_STEPS) {
            $this->steps[] = ['name' => '', 'approver_id' => ''];
        }
    }

    public function hapusTahap(int $index): void
    {
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
        $this->resetValidation();
    }

    public function pindahTahap(int $index, int $arah): void
    {
        $tujuan = $index + $arah;
        if (! isset($this->steps[$index], $this->steps[$tujuan])) {
            return;
        }
        [$this->steps[$index], $this->steps[$tujuan]] = [$this->steps[$tujuan], $this->steps[$index]];
        $this->resetValidation();
    }

    public function tutup(): void
    {
        $this->formTerbuka = false;
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $department = Department::findOrFail($this->departmentId);

        $this->steps = array_map(fn ($s) => ['name' => trim($s['name'] ?? ''), 'approver_id' => (string) ($s['approver_id'] ?? '')], $this->steps);

        $pesan = [];
        foreach (array_keys($this->steps) as $i) {
            $n = $i + 1;
            $pesan["steps.$i.name.required"] = "Step $n: step name is required.";
            $pesan["steps.$i.name.max"] = "Step $n: step name may not exceed 50 characters.";
            $pesan["steps.$i.approver_id.required"] = "Step $n: approver is required.";
            $pesan["steps.$i.approver_id.in"] = "Step $n: approver must be a user of {$department->name}.";
        }

        $this->validate([
            'steps'               => 'array|max:' . ApprovalFlow::MAX_STEPS,
            'steps.*.name'        => 'required|string|max:50',
            'steps.*.approver_id' => ['required', Rule::in($this->pilihanApprover()->pluck('id')->map(fn ($id) => (string) $id)->all())],
        ], $pesan + ['steps.max' => 'Maximum ' . ApprovalFlow::MAX_STEPS . ' approval steps.']);

        DB::transaction(function () use ($department) {
            ApprovalFlow::where('department_id', $department->id)->delete();
            if ($this->steps === []) {
                return;
            }

            $flow = ApprovalFlow::create(['department_id' => $department->id]);
            foreach ($this->steps as $i => $step) {
                $flow->steps()->create(['step_order' => $i + 1, 'name' => $step['name'], 'approver_id' => (int) $step['approver_id']]);
            }
        });

        $this->formTerbuka = false;
        $this->dispatch('approval-flow-notif', type: 'success', message: "Approval flow for {$department->name} saved.");
    }

    /**
     * Approver yang bisa dipilih: user internal (selain supplier) dari department yang sedang diatur.
     * Approver yang sudah tersimpan tapi user-nya pindah department tetap ikut, supaya tidak hilang diam-diam.
     */
    private function pilihanApprover()
    {
        $tersimpan = ApprovalFlowStep::whereHas('flow', fn ($q) => $q->where('department_id', $this->departmentId))
            ->whereNotNull('approver_id')->pluck('approver_id');

        return User::whereIn('role_id', DB::table('roles')->where('name', '!=', 'supplier')->pluck('id'))
            ->where(fn ($q) => $q->where('department_id', $this->departmentId)->orWhereIn('id', $tersimpan))
            ->with('role:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'role_id', 'department_id']);
    }

    public function render()
    {
        $search = trim($this->search);

        $departments = Department::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'description']);

        $flows = ApprovalFlow::with('steps.approver:id,name')
            ->whereIn('department_id', $departments->pluck('id'))
            ->get()
            ->keyBy('department_id');

        return view('livewire.admin.approval-flow-list', [
            'departments'     => $departments,
            'flows'           => $flows,
            'approvers'       => $this->formTerbuka ? $this->pilihanApprover() : collect(),
            'departmentAktif' => $this->formTerbuka ? $departments->firstWhere('id', $this->departmentId) ?? Department::find($this->departmentId) : null,
        ]);
    }
}
