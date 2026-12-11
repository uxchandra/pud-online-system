<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Permintaan Barang General (barang selain warehouse), mengikuti SPOT.
 *
 * Alur: Draft -> (ajukan) In Approval -> tahap disetujui berurutan -> Approved.
 * Ditolak di tahap mana pun -> Returned (pembuat merevisi lalu mengajukan ulang, round bertambah).
 * Draft/Returned bisa dibatalkan pembuat (Cancelled); PB tidak dihapus supaya nomornya tidak bolong.
 */
class PbGeneral extends Model
{
    public const DOCUMENT_TYPE = 'pb_general';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_IN_APPROVAL = 'in_approval';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABEL = [
        'draft'       => 'Draft',
        'in_approval' => 'In Approval',
        'approved'    => 'Approved',
        'returned'    => 'Returned',
        'cancelled'   => 'Cancelled',
    ];

    public const STATUS_BADGE = [
        'draft'       => 'default',
        'in_approval' => 'warning',
        'approved'    => 'success',
        'returned'    => 'danger',
        'cancelled'   => 'default',
    ];

    // Saran satuan di form (boleh diketik lain)
    public const UNITS = ['pcs', 'unit', 'set', 'box', 'pack', 'lusin', 'rim', 'roll', 'botol', 'kg', 'gram', 'liter', 'meter'];

    public const MAX_LINES = 100;

    protected $table = 'pb_general';

    protected $fillable = [
        'nomor', 'tanggal', 'department_id', 'tehai_hyou_no', 'status', 'round', 'current_step',
        'created_by', 'submitted_at', 'approved_at',
    ];

    protected $casts = [
        'tanggal'      => 'date',
        'submitted_at' => 'datetime',
        'approved_at'  => 'datetime',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'pb_general_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PbGeneralItem::class)->orderBy('line_no');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(DocumentApproval::class, 'document_id')->where('document_type', self::DOCUMENT_TYPE);
    }

    /* ---------- Hak akses ---------- */

    // Melihat PB semua department: izin pb_general.view_all (diatur per role; default admin & PUD)
    public static function lihatSemua(User $user): bool
    {
        return $user->can('pb_general.view_all');
    }

    /**
     * PB yang boleh dilihat user: semua (admin/PUD), department sendiri, buatannya,
     * dan PB yang pernah/sedang dia approve.
     */
    public function scopeTerlihatOleh(Builder $query, User $user): Builder
    {
        if (self::lihatSemua($user)) {
            return $query;
        }

        return $query->where(fn ($q) => $q
            ->where('created_by', $user->id)
            ->when($user->department_id, fn ($q) => $q->orWhere('department_id', $user->department_id))
            ->orWhereIn('id', DocumentApproval::where('document_type', self::DOCUMENT_TYPE)->where('approver_id', $user->id)->select('document_id')));
    }

    // PB yang tahap aktifnya sedang menunggu user ini
    public function scopeMenungguApprovalDari(Builder $query, User $user): Builder
    {
        return $query->where('status', self::STATUS_IN_APPROVAL)
            ->whereExists(fn ($q) => $q->from('document_approvals as da')
                ->whereColumn('da.document_id', 'pb_general.id')
                ->where('da.document_type', self::DOCUMENT_TYPE)
                ->whereColumn('da.round', 'pb_general.round')
                ->whereColumn('da.step_order', 'pb_general.current_step')
                ->where('da.status', DocumentApproval::STATUS_PENDING)
                ->where('da.approver_id', $user->id));
    }

    public function bisaDilihat(User $user): bool
    {
        return static::whereKey($this->id)->terlihatOleh($user)->exists();
    }

    public function bisaDiubah(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_RETURNED], true);
    }

    public function milik(User $user): bool
    {
        return $this->created_by === $user->id;
    }

    // Tahap approval yang sedang menunggu tindakan (atau null)
    public function tahapAktif(): ?DocumentApproval
    {
        if ($this->status !== self::STATUS_IN_APPROVAL || $this->current_step === null) {
            return null;
        }

        return $this->approvals()->with('approver:id,name')
            ->where('round', $this->round)->where('step_order', $this->current_step)
            ->where('status', DocumentApproval::STATUS_PENDING)->first();
    }

    /* ---------- Penomoran ---------- */

    // {urut}/{nama dept}/{bulan}/{tahun}, urut per department per tahun. Dipanggil di dalam transaksi.
    public static function nomorBaru(Department $department, \DateTimeInterface $tanggal): string
    {
        $urut = DocumentSequence::berikutnya(self::DOCUMENT_TYPE, $department->id, (int) $tanggal->format('Y'));

        return $urut . '/' . $department->name . '/' . $tanggal->format('m') . '/' . $tanggal->format('Y');
    }

    /* ---------- Alur approval ---------- */

    /**
     * Ajukan PB: tahap disalin dari Approval Flows department PB saat ini.
     *
     * @throws InvalidArgumentException bila status tidak sesuai / alur belum diatur
     */
    public function ajukan(): void
    {
        DB::transaction(function () {
            $pb = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            if (! $pb->bisaDiubah()) {
                throw new InvalidArgumentException('This PB has already been submitted.');
            }
            if (! $pb->items()->exists()) {
                throw new InvalidArgumentException('At least 1 item is required.');
            }

            $flow = ApprovalFlow::with('steps')->where('department_id', $pb->department_id)->first();
            if (! $flow || $flow->steps->isEmpty()) {
                throw new InvalidArgumentException("Approval flow for department {$pb->department->name} has not been set. Contact the administrator.");
            }
            if ($flow->steps->contains(fn ($s) => $s->approver_id === null)) {
                throw new InvalidArgumentException("Approval flow for department {$pb->department->name} has a step without an approver. Contact the administrator.");
            }

            $round = $pb->round + 1;
            foreach ($flow->steps as $step) {
                DocumentApproval::create([
                    'document_type' => self::DOCUMENT_TYPE,
                    'document_id'   => $pb->id,
                    'round'         => $round,
                    'step_order'    => $step->step_order,
                    'step_name'     => $step->name,
                    'approver_id'   => $step->approver_id,
                ]);
            }

            $pb->update([
                'status'       => self::STATUS_IN_APPROVAL,
                'round'        => $round,
                'current_step' => $flow->steps->first()->step_order,
                'submitted_at' => now(),
                'approved_at'  => null,
            ]);
            $this->setRawAttributes($pb->getAttributes(), true);
        });
    }

    /**
     * Setujui tahap aktif. Mengembalikan pesan hasil.
     */
    public function setujui(User $user, ?string $notes): string
    {
        return DB::transaction(function () use ($user, $notes) {
            $pb = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $tahap = $pb->tahapAktif();
            if (! $tahap || $tahap->approver_id !== $user->id) {
                throw new InvalidArgumentException('This PB is not waiting for your approval.');
            }

            $tahap->update(['status' => DocumentApproval::STATUS_APPROVED, 'notes' => $notes ?: null, 'acted_at' => now()]);

            $next = $pb->approvals()->where('round', $pb->round)->where('step_order', '>', $tahap->step_order)->orderBy('step_order')->first();
            $pb->update($next
                ? ['current_step' => $next->step_order]
                : ['status' => self::STATUS_APPROVED, 'current_step' => null, 'approved_at' => now()]);
            $this->setRawAttributes($pb->getAttributes(), true);

            return $next ? "Approved. Forwarded to step {$next->step_name}." : 'PB fully approved.';
        });
    }

    /**
     * Tolak tahap aktif: PB kembali ke pembuat (Returned), tahap berikutnya dilewati.
     */
    public function tolak(User $user, string $notes): void
    {
        DB::transaction(function () use ($user, $notes) {
            $pb = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $tahap = $pb->tahapAktif();
            if (! $tahap || $tahap->approver_id !== $user->id) {
                throw new InvalidArgumentException('This PB is not waiting for your approval.');
            }

            $tahap->update(['status' => DocumentApproval::STATUS_REJECTED, 'notes' => $notes, 'acted_at' => now()]);
            $pb->approvals()->where('round', $pb->round)->where('status', DocumentApproval::STATUS_PENDING)
                ->update(['status' => DocumentApproval::STATUS_CANCELLED]);
            $pb->update(['status' => self::STATUS_RETURNED, 'current_step' => null]);
            $this->setRawAttributes($pb->getAttributes(), true);
        });
    }

    public function batalkan(): void
    {
        $batal = static::whereKey($this->id)->whereIn('status', [self::STATUS_DRAFT, self::STATUS_RETURNED])
            ->update(['status' => self::STATUS_CANCELLED, 'current_step' => null, 'updated_at' => now()]);
        if (! $batal) {
            throw new InvalidArgumentException('Only Draft or Returned PB can be cancelled.');
        }
        $this->refresh();
    }
}
