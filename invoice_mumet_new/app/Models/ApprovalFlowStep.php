<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tahap approval, contoh: 1. Checked (Bp Pambudi), 2. Approved (Bp Jamil).
 */
class ApprovalFlowStep extends Model
{
    protected $fillable = ['approval_flow_id', 'step_order', 'name', 'approver_id'];

    public function flow(): BelongsTo
    {
        return $this->belongsTo(ApprovalFlow::class, 'approval_flow_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
