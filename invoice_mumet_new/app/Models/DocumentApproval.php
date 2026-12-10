<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu tahap approval sebuah dokumen pada pengajuan ke-{round}. Disalin dari Approval Flows saat diajukan.
 */
class DocumentApproval extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled'; // tahap berikutnya dibatalkan karena tahap sebelumnya menolak

    public const STATUS_LABEL = [
        'pending'   => 'Waiting',
        'approved'  => 'Approved',
        'rejected'  => 'Returned',
        'cancelled' => 'Skipped',
    ];

    public const STATUS_BADGE = [
        'pending'   => 'warning',
        'approved'  => 'success',
        'rejected'  => 'danger',
        'cancelled' => 'default',
    ];

    protected $fillable = ['document_type', 'document_id', 'round', 'step_order', 'step_name', 'approver_id', 'status', 'notes', 'acted_at'];

    protected $casts = [
        'acted_at' => 'datetime',
    ];

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
