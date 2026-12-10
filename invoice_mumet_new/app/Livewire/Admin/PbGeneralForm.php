<?php

namespace App\Livewire\Admin;

use App\Models\ApprovalFlow;
use App\Models\Barang;
use App\Models\DocumentSequence;
use App\Models\PbGeneral;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Component;

/**
 * Form buat / revisi PB General. Hanya pembuat yang bisa mengubah, saat Draft atau Returned.
 * Nomor dibuat saat pertama kali disimpan; tanggal PB selalu tanggal hari ini.
 */
class PbGeneralForm extends Component
{
    public ?PbGeneral $pb = null;

    public ?string $tehai_hyou_no = '';

    /** @var array<int, array<string, mixed>> */
    public array $lines = [];

    public function mount(?PbGeneral $pb = null): void
    {
        $user = auth()->user();

        if ($pb?->exists) {
            abort_unless($pb->milik($user), 404);
            if (! $pb->bisaDiubah()) {
                session()->flash('pb-notif', ['type' => 'error', 'message' => 'A PB that is in approval or already processed cannot be edited.']);
                $this->redirectRoute('admin.permintaan-barang.general.show', $pb, navigate: true);
                return;
            }
            $this->pb = $pb;
            $this->tehai_hyou_no = $pb->tehai_hyou_no;
            $this->lines = $pb->items->map(fn ($i) => [
                'mesin'             => (string) $i->mesin,
                'kode_account'      => $i->kode_account,
                'barang_id'         => $i->barang_id ? (string) $i->barang_id : '',
                'kode_barang'       => (string) $i->kode_barang,
                'nama_barang'       => $i->nama_barang,
                'qty'               => rtrim(rtrim((string) $i->qty, '0'), '.'),
                'satuan'            => $i->satuan,
                'tanggal_pemakaian' => $i->tanggal_pemakaian->format('Y-m-d'),
                'keterangan'        => (string) $i->keterangan,
            ])->all();
        } else {
            abort_unless($user->department_id, 403, 'Your account has no department yet. Contact the administrator.');
            $this->lines = [$this->barisKosong()];
        }
    }

    private function barisKosong(): array
    {
        return ['mesin' => '', 'kode_account' => '', 'barang_id' => '', 'kode_barang' => '', 'nama_barang' => '', 'qty' => '', 'satuan' => '', 'tanggal_pemakaian' => '', 'keterangan' => ''];
    }

    public function tambahBaris(): void
    {
        if (count($this->lines) < PbGeneral::MAX_LINES) {
            // Kode account & tanggal pemakaian biasanya sama dengan baris sebelumnya
            $akhir = end($this->lines) ?: [];
            $this->lines[] = ['kode_account' => $akhir['kode_account'] ?? '', 'tanggal_pemakaian' => $akhir['tanggal_pemakaian'] ?? ''] + $this->barisKosong();
        }
    }

    public function hapusBaris(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        $this->resetValidation();
    }

    // Barang dipilih dari Item List: nama, kode & satuan diambil dari master
    public function updatedLines($value, string $key): void
    {
        [$index, $field] = explode('.', $key, 2) + [1 => null];
        if ($field !== 'barang_id' || ! isset($this->lines[$index])) {
            return;
        }

        $barang = $value ? Barang::find($value) : null;
        $this->lines[$index]['kode_barang'] = $barang?->kode_barang ?? '';
        $this->lines[$index]['nama_barang'] = $barang?->nama_barang ?? '';
        if ($barang?->satuan) {
            $this->lines[$index]['satuan'] = $barang->satuan;
        }
    }

    public function simpan(bool $ajukan = false): void
    {
        $user = auth()->user();
        $data = $this->validasi();

        try {
            $pb = DB::transaction(function () use ($user, $data) {
                if ($this->pb) {
                    $pb = PbGeneral::whereKey($this->pb->id)->lockForUpdate()->firstOrFail();
                    if (! $pb->bisaDiubah()) {
                        throw new InvalidArgumentException('A PB that is in approval or already processed cannot be edited.');
                    }
                    $pb->update(['tehai_hyou_no' => $data['tehai_hyou_no']]);
                    $pb->items()->delete();
                } else {
                    $department = $user->department;
                    $tanggal = now();
                    $pb = PbGeneral::create([
                        'nomor'         => PbGeneral::nomorBaru($department, $tanggal),
                        'tanggal'       => $tanggal->toDateString(),
                        'department_id' => $department->id,
                        'tehai_hyou_no' => $data['tehai_hyou_no'],
                        'status'        => PbGeneral::STATUS_DRAFT,
                        'created_by'    => $user->id,
                    ]);
                }

                foreach ($data['lines'] as $i => $line) {
                    $pb->items()->create(['line_no' => $i + 1] + $line);
                }

                return $pb;
            });

            $pesan = "PB {$pb->nomor} saved as " . PbGeneral::STATUS_LABEL[$pb->status] . '.';
            if ($ajukan) {
                $pb->ajukan();
                $pesan = "PB {$pb->nomor} submitted for approval.";
            }
        } catch (InvalidArgumentException $e) {
            // PB tetap tersimpan sebagai draft bila gagal diajukan (mis. alur approval belum diatur)
            if (isset($pb)) {
                session()->flash('pb-notif', ['type' => 'error', 'message' => "PB {$pb->nomor} saved, but could not be submitted: {$e->getMessage()}"]);
                $this->redirectRoute('admin.permintaan-barang.general.show', $pb, navigate: true);
                return;
            }
            $this->dispatch('pb-notif', type: 'error', message: $e->getMessage());
            return;
        }

        session()->flash('pb-notif', ['type' => 'success', 'message' => $pesan]);
        $this->redirectRoute('admin.permintaan-barang.general.show', $pb, navigate: true);
    }

    /**
     * Validasi & ubah isi form menjadi data siap simpan.
     */
    private function validasi(): array
    {
        $this->tehai_hyou_no = trim((string) $this->tehai_hyou_no);
        $this->lines = array_map(fn ($l) => array_map(fn ($v) => is_string($v) ? trim($v) : $v, $l + $this->barisKosong()), $this->lines);

        $pesan = ['lines.required' => 'At least 1 item is required.', 'lines.max' => 'Maximum ' . PbGeneral::MAX_LINES . ' item lines.'];
        $label = [];
        foreach (array_keys($this->lines) as $i) {
            $n = $i + 1;
            foreach (['mesin' => 'machine/unit code', 'kode_account' => 'account code', 'barang_id' => 'item', 'kode_barang' => 'item code',
                'nama_barang' => 'item name', 'qty' => 'quantity', 'satuan' => 'unit', 'tanggal_pemakaian' => 'usage date', 'keterangan' => 'remarks'] as $f => $l) {
                $label["lines.$i.$f"] = "line $n $l";
            }
        }

        $this->validate([
            'tehai_hyou_no'             => 'nullable|string|max:50',
            'lines'                     => 'required|array|max:' . PbGeneral::MAX_LINES,
            'lines.*.mesin'             => 'nullable|string|max:255',
            'lines.*.kode_account'      => 'required|string|max:30',
            'lines.*.barang_id'         => 'nullable|exists:barang,id',
            'lines.*.kode_barang'       => 'nullable|string|max:50',
            'lines.*.nama_barang'       => 'required|string|max:255',
            'lines.*.qty'               => 'required|numeric|gt:0|lt:10000000000000',
            'lines.*.satuan'            => 'required|string|max:20',
            'lines.*.tanggal_pemakaian' => 'required|date_format:Y-m-d',
            'lines.*.keterangan'        => 'nullable|string|max:1000',
        ], $pesan, $label);

        // Barang & mesin dari Item List: kode & nama mengikuti master
        $master = Barang::whereIn('id', array_filter(array_column($this->lines, 'barang_id')))->get()->keyBy('id');
        $mesin = Barang::whereIn('kode_barang', array_filter(array_column($this->lines, 'mesin')))->get()->keyBy('kode_barang');

        return [
            'tehai_hyou_no' => $this->tehai_hyou_no ?: null,
            'lines'         => array_map(function ($l) use ($master, $mesin) {
                $barang = $l['barang_id'] ? $master->get($l['barang_id']) : null;

                return [
                    'mesin'             => $l['mesin'] ?: null,
                    'mesin_barang_id'   => $l['mesin'] ? $mesin->get($l['mesin'])?->id : null,
                    'kode_account'      => $l['kode_account'],
                    'barang_id'         => $barang?->id,
                    'kode_barang'       => $barang?->kode_barang ?? ($l['kode_barang'] ?: null),
                    'nama_barang'       => $barang?->nama_barang ?? $l['nama_barang'],
                    'qty'               => round((float) $l['qty'], 2),
                    'satuan'            => $l['satuan'],
                    'tanggal_pemakaian' => $l['tanggal_pemakaian'],
                    'keterangan'        => $l['keterangan'] ?: null,
                ];
            }, $this->lines),
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $department = $this->pb?->department ?? $user->department;

        // Perkiraan nomor untuk PB baru (nomor pasti dibuat saat disimpan)
        $perkiraanNomor = null;
        if (! $this->pb && $department) {
            $akhir = DocumentSequence::where('document_type', PbGeneral::DOCUMENT_TYPE)->where('department_id', $department->id)
                ->where('tahun', now()->year)->value('last_number') ?? 0;
            $perkiraanNomor = ($akhir + 1) . '/' . $department->name . '/' . now()->format('m/Y');
        }

        // Barang nonaktif yang sudah terpilih tetap ikut supaya pilihannya tidak hilang
        $barang = Barang::where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', array_filter(array_column($this->lines, 'barang_id'))))
            ->orderBy('kode_barang')->get(['id', 'kode_barang', 'nama_barang']);

        return view('livewire.admin.pb-general-form', [
            'department'      => $department,
            'perkiraanNomor'  => $perkiraanNomor,
            'punyaAlur'       => $department && ApprovalFlow::where('department_id', $department->id)->whereHas('steps')->exists(),
            'barangOptions'   => $barang->map(fn ($b) => ['id' => $b->id, 'label' => "{$b->kode_barang} — {$b->nama_barang}"])->all(),
            'mesinOptions'    => $barang,
        ]);
    }
}
