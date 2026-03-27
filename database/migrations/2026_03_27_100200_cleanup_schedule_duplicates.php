<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Delete true duplicates: same (user_id, date, shift_start, shift_end, shift_type)
        // where one row has subdivision_id IS NULL and another has subdivision_id IS NOT NULL.
        // Keep the row with subdivision_id.
        $duplicates = DB::table('work_schedules as ws1')
            ->select('ws1.id')
            ->join('work_schedules as ws2', function ($join) {
                $join->on('ws1.user_id', '=', 'ws2.user_id')
                    ->on('ws1.date', '=', 'ws2.date')
                    ->on('ws1.shift_start', '=', 'ws2.shift_start')
                    ->on('ws1.shift_end', '=', 'ws2.shift_end')
                    ->on('ws1.shift_type', '=', 'ws2.shift_type');
            })
            ->whereNull('ws1.subdivision_id')
            ->whereNotNull('ws2.subdivision_id')
            ->pluck('id');

        if ($duplicates->isNotEmpty()) {
            DB::table('work_schedules')
                ->whereIn('id', $duplicates->toArray())
                ->delete();
        }
    }

    public function down(): void
    {
        // Cannot restore deleted rows
    }
};
