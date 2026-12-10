<?php

namespace App\Livewire\Admin;

use App\Models\PbGeneral;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Detail PB General: info, barang, riwayat approval & tindakan (ajukan, batalkan, setujui, tolak).
 */
class PbGeneralDetail extends Component
{
    public PbGeneral $pb;

    // Modal approve / reject
    public ?string $aksi = null; // 'approve' | 'reject'
    public string $notes = '';

    public function mount(PbGeneral $pb): void
    {
        abort_unless($pb->bisaDilihat(auth()->user()), 404);
        $this->pb = $pb;
    }

    public function bukaAksi(string $aksi): void
    {
        $this->aksi = in_array($aksi, ['approve', 'reject'], true) ? $aksi : null;
        $this->notes = '';
        $this->resetValidation();
    }

    public function tutupAksi(): void
    {
        $this->aksi = null;
        $this->resetValidation();
    }

    public function kirimAksi(): void
    {
        $this->notes = trim($this->notes);
        $this->validate(
            ['notes' => [$this->aksi === 'reject' ? 'required' : 'nullable', 'string', 'max:1000']],
            ['notes.required' => 'The reason for returning is required.'],
        );

        $this->jalankan(function () {
            if ($this->aksi === 'reject') {
                $this->pb->tolak(auth()->user(), $this->notes);
                return 'PB returned to the requester for revision.';
            }

            return $this->pb->setujui(auth()->user(), $this->notes);
        });
        $this->aksi = null;
    }

    public function ajukan(): void
    {
        abort_unless($this->pb->milik(auth()->user()), 403);
        $this->jalankan(function () {
            $this->pb->ajukan();
            return "PB {$this->pb->nomor} submitted for approval.";
        });
    }

    public function batalkan(): void
    {
        abort_unless($this->pb->milik(auth()->user()), 403);
        $this->jalankan(function () {
            $this->pb->batalkan();
            return "PB {$this->pb->nomor} cancelled.";
        });
    }

    private function jalankan(callable $aksi): void
    {
        try {
            $pesan = $aksi();
            $this->dispatch('pb-notif', type: 'success', message: $pesan);
        } catch (InvalidArgumentException $e) {
            $this->dispatch('pb-notif', type: 'error', message: $e->getMessage());
        }
        $this->pb->refresh();
    }

    public function render()
    {
        $user = auth()->user();
        $this->pb->loadMissing('department', 'createdBy:id,name', 'items');
        $tahapAktif = $this->pb->tahapAktif();
        $milik = $this->pb->milik($user);

        return view('livewire.admin.pb-general-detail', [
            'riwayat'    => $this->pb->approvals()->with('approver:id,name')->orderByDesc('round')->orderBy('step_order')->get()->groupBy('round'),
            'tahapAktif' => $tahapAktif,
            'bisaUbah'   => $milik && $this->pb->bisaDiubah(),
            'bisaSetuju' => $tahapAktif && $tahapAktif->approver_id === $user->id,
        ]);
    }
}
