<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserExternalMapping;
use App\Models\WorkSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OneCScheduleController extends Controller
{
    public function syncSchedule(Request $request): JsonResponse
    {
        $request->validate([
            'entries' => 'required|array',
            'entries.*.employee_id' => 'required|string',
            'entries.*.date' => 'required|date',
            'entries.*.shift_start' => 'nullable|string',
            'entries.*.shift_end' => 'nullable|string',
            'entries.*.shift_type' => 'nullable|string',
            'entries.*.subdivision_name' => 'nullable|string',
            'entries.*.subdivision_key' => 'nullable|string',
        ]);

        $synced = 0;
        $errors = 0;

        $subdivisionMap = \App\Models\Subdivision::whereNotNull('external_1c_id')
            ->pluck('id', 'external_1c_id')
            ->toArray();

        foreach ($request->input('entries') as $entry) {
            try {
                $mapping = UserExternalMapping::where('external_system', '1c')
                    ->where('external_id', $entry['employee_id'])
                    ->first();

                $subdivisionId = null;
                $subdivisionKey = $entry['subdivision_key'] ?? null;
                if ($subdivisionKey) {
                    $subdivisionId = $subdivisionMap[$subdivisionKey] ?? null;
                }

                $shiftStart = $entry['shift_start'] ?? null;

                $findQuery = WorkSchedule::where('external_employee_id', $entry['employee_id'])
                    ->where('date', $entry['date']);
                if ($shiftStart) {
                    $findQuery->where('shift_start', $shiftStart);
                }
                if ($subdivisionId !== null) {
                    $findQuery->where('subdivision_id', $subdivisionId);
                } else {
                    $findQuery->whereNull('subdivision_id');
                }

                $existing = $findQuery->first();

                $values = [
                    'user_id' => $mapping?->user_id,
                    'shift_start' => $shiftStart,
                    'shift_end' => $entry['shift_end'] ?? null,
                    'shift_type' => $entry['shift_type'] ?? null,
                    'subdivision_name' => $entry['subdivision_name'] ?? null,
                    'subdivision_id' => $subdivisionId,
                    'source' => '1c',
                    'synced_at' => now(),
                ];

                if ($existing) {
                    $existing->update($values);
                } else {
                    WorkSchedule::create(array_merge($values, [
                        'external_employee_id' => $entry['employee_id'],
                        'date' => $entry['date'],
                    ]));
                }
                $synced++;
            } catch (\Exception $e) {
                Log::error('1C schedule sync error', ['entry' => $entry, 'error' => $e->getMessage()]);
                $errors++;
            }
        }

        return response()->json([
            'success' => true,
            'synced' => $synced,
            'errors' => $errors,
        ]);
    }

    public function syncMappings(Request $request): JsonResponse
    {
        $request->validate([
            'mappings' => 'required|array',
            'mappings.*.external_id' => 'required|string',
            'mappings.*.user_id' => 'required|integer|exists:users,id',
        ]);

        $synced = 0;
        foreach ($request->input('mappings') as $m) {
            UserExternalMapping::updateOrCreate(
                ['external_system' => '1c', 'external_id' => $m['external_id']],
                ['user_id' => $m['user_id']]
            );
            $synced++;
        }

        return response()->json(['success' => true, 'synced' => $synced]);
    }
}
