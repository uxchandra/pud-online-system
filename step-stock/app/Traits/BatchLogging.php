<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

trait BatchLogging
{
    protected static bool $isBatchOperation = false;

    public static function startBatch()
    {
        static::$isBatchOperation = true;
    }

    public static function endBatch()
    {
        static::$isBatchOperation = false;
    }

    public static function isBatchOperation(): bool
    {
        return static::$isBatchOperation;
    }

    protected function logBatchActivity($description, $items)
    {
        activity()
            ->withProperties([
                'total_items' => count($items),
                'items' => $items
            ])
            ->log($description);
    }
}
