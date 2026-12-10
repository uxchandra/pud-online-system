<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Alur approval: 1 alur per department, dikelola di menu Data Master > Approval Flows.
 * - PB General mengikuti alur department pembuatnya
 * - PB Warehouse selalu mengikuti alur department PUD
 */
class ApprovalFlow extends Model
{
    public const MAX_STEPS = 10;

    protected $fillable = ['department_id'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalFlowStep::class)->orderBy('step_order');
    }
}
