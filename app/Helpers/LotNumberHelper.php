<?php

namespace App\Helpers;

use App\Modules\Warehouse\Models\Lot;
use Illuminate\Support\Facades\DB;

class LotNumberHelper
{
    /**
     * Generate a unique lot number
     * Format: LOT-YYYYMMDD-XXXX (e.g., LOT-20241215-0001)
     */
    public static function generate(): string
    {
        return DB::transaction(function () {
            $baseNumber = 'LOT-' . now()->format('Ymd') . '-';
            // A unique sequence row serializes generation, including the first lot of a day.
            DB::table('sequences')->insertOrIgnore(['type'=>'lot', 'prefix'=>$baseNumber, 'next_number'=>1]);
            $sequence = DB::table('sequences')->where('type','lot')->where('prefix',$baseNumber)->lockForUpdate()->first();
            $lastLot = Lot::where('lot_number', 'like', $baseNumber . '%')
                ->orderByRaw('LENGTH(lot_number) DESC')->orderByDesc('lot_number')->lockForUpdate()->first();
            $historical = $lastLot ? (int) substr($lastLot->lot_number, strlen($baseNumber)) : 0;
            $next = max((int) $sequence->next_number, $historical + 1);
            DB::table('sequences')->where('id', $sequence->id)->update(['next_number'=>$next + 1]);
            return $baseNumber . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}

