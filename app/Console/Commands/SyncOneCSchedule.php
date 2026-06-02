<?php

namespace App\Console\Commands;

use App\Models\Subdivision;
use App\Models\User;
use App\Models\UserExternalMapping;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncOneCSchedule extends Command
{
    protected $signature = 'onec:sync-schedule
                            {--month= : Month (1-12), defaults to current}
                            {--year= : Year, defaults to current}
                            {--sync-employees : Also sync employee list from 1C}
                            {--sync-subdivisions : Sync subdivisions from 1C}
                            {--sync-all : Sync subdivisions + employees + schedule}
                            {--dry-run : Show what would be imported without saving}';

    protected $description = 'Import work schedules, employees and subdivisions from 1C via OData API';

    private string $baseUrl;

    private string $login;

    private string $password;

    public function handle(): int
    {
        $this->baseUrl = rtrim(config('services.1c.api_url', 'http://omsk.24ff.su/UT'), '/');
        $this->login = 'Интегратор';
        $this->password = 'Alim.2003';

        $month = (int) ($this->option('month') ?: now()->month);
        $year = (int) ($this->option('year') ?: now()->year);
        $syncAll = $this->option('sync-all');

        $this->info('=== 1C Sync ===');
        $this->info("Period: {$month}/{$year}");

        if ($syncAll || $this->option('sync-subdivisions')) {
            $this->syncSubdivisions();
        }

        if ($syncAll || $this->option('sync-employees')) {
            $this->syncEmployees();
        }

        $this->syncSchedules($month, $year);

        return 0;
    }

    private function odataGet(string $entity, array $params = []): ?array
    {
        $url = "{$this->baseUrl}/odata/standard.odata/{$entity}";
        $query = array_merge(['$format' => 'json'], $params);

        try {
            $response = Http::withBasicAuth($this->login, $this->password)
                ->timeout(120)
                ->get($url, $query);

            if (! $response->successful()) {
                $this->error("OData request failed: {$response->status()} - {$response->body()}");

                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            $this->error("OData connection error: {$e->getMessage()}");

            return null;
        }
    }

    private function syncSubdivisions(): void
    {
        $this->info("\n--- Syncing subdivisions ---");

        $data = $this->odataGet('Catalog_СтруктураПредприятия', [
            '$select' => 'Ref_Key,Description,Parent_Key,DeletionMark',
            '$filter' => 'DeletionMark eq false',
        ]);

        if (! $data || empty($data['value'])) {
            $this->error('No subdivisions found in 1C');

            return;
        }

        $items = $data['value'];
        $this->info('Found '.count($items).' subdivisions in 1C');

        $emptyGuid = '00000000-0000-0000-0000-000000000000';

        $byRef = [];
        foreach ($items as $item) {
            $byRef[$item['Ref_Key']] = $item;
        }

        $created = 0;
        $updated = 0;

        $rootItems = array_filter($items, fn ($i) => $i['Parent_Key'] === $emptyGuid);
        $childItems = array_filter($items, fn ($i) => $i['Parent_Key'] !== $emptyGuid);

        $order = 1;
        foreach ($rootItems as $item) {
            $name = trim($item['Description']);
            if (! $name || str_starts_with($name, 'АРХИВ')) {
                continue;
            }

            $sub = Subdivision::where('external_1c_id', $item['Ref_Key'])->first();
            if ($sub) {
                $sub->update(['name' => $name, 'level' => 1, 'order' => $order]);
                $updated++;
            } else {
                $sub = Subdivision::create([
                    'name' => $name,
                    'external_1c_id' => $item['Ref_Key'],
                    'parent_id' => null,
                    'level' => 1,
                    'order' => $order,
                ]);
                $created++;
                $this->line("  + {$name}");
            }
            $order++;
        }

        foreach ($childItems as $item) {
            $name = trim($item['Description']);
            if (! $name || str_starts_with($name, 'АРХИВ')) {
                continue;
            }

            $parentSub = Subdivision::where('external_1c_id', $item['Parent_Key'])->first();
            if (! $parentSub) {
                $parentItem = $byRef[$item['Parent_Key']] ?? null;
                if ($parentItem) {
                    $parentName = trim($parentItem['Description']);
                    if (str_starts_with($parentName, 'АРХИВ')) {
                        continue;
                    }

                    $grandParentSub = null;
                    if ($parentItem['Parent_Key'] !== $emptyGuid) {
                        $grandParentSub = Subdivision::where('external_1c_id', $parentItem['Parent_Key'])->first();
                    }

                    $parentSub = Subdivision::create([
                        'name' => $parentName,
                        'external_1c_id' => $parentItem['Ref_Key'],
                        'parent_id' => $grandParentSub?->id,
                        'level' => $grandParentSub ? $grandParentSub->level + 1 : 2,
                        'order' => $order++,
                    ]);
                    $created++;
                    $this->line("  + {$parentName} (auto-created parent)");
                }
            }

            if (! $parentSub) {
                continue;
            }

            $sub = Subdivision::where('external_1c_id', $item['Ref_Key'])->first();
            if ($sub) {
                $sub->update([
                    'name' => $name,
                    'parent_id' => $parentSub->id,
                    'level' => $parentSub->level + 1,
                ]);
                $updated++;
            } else {
                Subdivision::create([
                    'name' => $name,
                    'external_1c_id' => $item['Ref_Key'],
                    'parent_id' => $parentSub->id,
                    'level' => $parentSub->level + 1,
                    'order' => $order++,
                ]);
                $created++;
                $this->line("    + {$name} (-> {$parentSub->name})");
            }
        }

        $this->info("Subdivisions sync: {$created} created, {$updated} updated");
    }

    private function syncEmployees(): void
    {
        $this->info("\n--- Syncing employees ---");

        $data = $this->odataGet('Catalog_Сотрудники', [
            '$select' => 'Ref_Key,Description,ФизЛицо_Key,Подразделение_Key,Должность_Key,DeletionMark,IsFolder',
            '$filter' => 'DeletionMark eq false and IsFolder eq false',
        ]);

        if (! $data || empty($data['value'])) {
            $this->error('No employees found in 1C');

            return;
        }

        $employees = $data['value'];
        $this->info('Found '.count($employees).' employees in 1C');

        $subdivisionMap = Subdivision::whereNotNull('external_1c_id')
            ->pluck('id', 'external_1c_id')
            ->toArray();

        $mapped = 0;
        $subdivisionAssigned = 0;
        $skippedCount = 0;

        foreach ($employees as $emp) {
            $refKey = $emp['Ref_Key'];
            $name = trim($emp['Description']);
            if (! $name) {
                continue;
            }

            $subdivisionKey = $emp['Подразделение_Key'] ?? null;
            $emptyGuid = '00000000-0000-0000-0000-000000000000';
            $crmSubdivisionId = null;
            if ($subdivisionKey && $subdivisionKey !== $emptyGuid) {
                $crmSubdivisionId = $subdivisionMap[$subdivisionKey] ?? null;
            }

            $existingMapping = UserExternalMapping::where('external_system', '1c')
                ->where('external_id', $refKey)
                ->first();

            if ($existingMapping) {
                if ($crmSubdivisionId && $existingMapping->user) {
                    $user = $existingMapping->user;
                    if ($user->subdivision_id !== $crmSubdivisionId) {
                        $user->update(['subdivision_id' => $crmSubdivisionId]);
                        $subdivisionAssigned++;
                    }
                }
                $this->backfillScheduleUserIds($refKey, $existingMapping->user_id);
                $mapped++;

                continue;
            }

            $nameParts = explode(' ', $name, 3);
            $surname = $nameParts[0];
            $firstName = $nameParts[1] ?? '';

            $existingUser = User::where(function ($q) use ($name, $surname, $firstName) {
                $q->whereRaw("CONCAT(name, ' ', surname) = ?", [$name])
                    ->orWhereRaw("CONCAT(surname, ' ', name) = ?", [$name])
                    ->orWhere(function ($q2) use ($surname, $firstName) {
                        if ($firstName) {
                            $q2->where('name', $firstName)->where('surname', $surname);
                            $q2->orWhere('name', $surname)->where('surname', $firstName);
                        }
                    });
            })->first();

            if ($existingUser) {
                UserExternalMapping::updateOrCreate(
                    ['user_id' => $existingUser->id, 'external_system' => '1c'],
                    ['external_id' => $refKey]
                );
                if ($crmSubdivisionId) {
                    $existingUser->update(['subdivision_id' => $crmSubdivisionId]);
                    $subdivisionAssigned++;
                }
                $this->backfillScheduleUserIds($refKey, $existingUser->id);
                $mapped++;
                $this->line("  Mapped: {$name} -> User #{$existingUser->id}");

                continue;
            }

            $this->line("  [SKIP] No CRM user found for: {$name} (1C: {$refKey})");
            $skippedCount++;
        }

        $this->info("Employees: {$mapped} mapped, {$subdivisionAssigned} subdivision assigned, {$skippedCount} skipped (no match)");
    }

    private function syncSchedules(int $month, int $year): void
    {
        $this->info("\n--- Syncing schedules for {$month}/{$year} ---");

        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $monthForFilter = $monthStart->format('Y-m-d').'T00:00:00';

        $data = $this->odataGet('Document_ПлановыйГрафик', [
            '$filter' => "Posted eq true and Месяц eq datetime'{$monthForFilter}'",
            '$select' => 'Ref_Key,Number,Date,Подразделение_Key,Месяц,МесяцРегистрацииСтрокой,Год,НовыйФормат',
        ]);

        if (! $data || empty($data['value'])) {
            $this->warn("No schedule documents found for {$month}/{$year}");

            return;
        }

        $documents = $data['value'];
        $this->info('Found '.count($documents).' schedule documents');

        $subdivisions = $this->loadSubdivisionNames();
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        $mappingCache = UserExternalMapping::where('external_system', '1c')
            ->pluck('user_id', 'external_id')
            ->toArray();

        $subdivisionMap = Subdivision::whereNotNull('external_1c_id')
            ->pluck('id', 'external_1c_id')
            ->toArray();

        $totalEntries = 0;
        $synced = 0;
        $skipped = 0;
        $purged = 0;

        foreach ($documents as $doc) {
            $docKey = $doc['Ref_Key'];
            $subdivisionKey = $doc['Подразделение_Key'];
            $subdivisionName = $subdivisions[$subdivisionKey] ?? 'Unknown';
            $crmSubdivisionId = $subdivisionMap[$subdivisionKey] ?? null;
            $isNewFormat = $doc['НовыйФормат'] ?? false;
            $syncedKeys = [];

            $this->info("\n  #{$doc['Number']} {$subdivisionName} (sub_id: {$crmSubdivisionId}, format: ".($isNewFormat ? 'new' : 'old').')');

            $singleDoc = $this->odataGet("Document_ПлановыйГрафик(guid'{$docKey}')", []);
            if (! $singleDoc) {
                $this->error('    Failed to fetch document');

                continue;
            }

            if ($isNewFormat) {
                $rows = $singleDoc['ИндивидуальныйГрафик'] ?? [];
                $this->info('    Rows: '.count($rows));

                foreach ($rows as $row) {
                    $employeeKey = $row['Сотрудник_Key'];
                    $userId = $mappingCache[$employeeKey] ?? null;
                    $date = Carbon::parse($row['ДеньДатой']);
                    $shiftStart = Carbon::parse($row['ВремяНачала'])->format('H:i');
                    $shiftEnd = Carbon::parse($row['ВремяОкончания'])->format('H:i');

                    $totalEntries++;
                    $syncedKeys[] = $this->makeScheduleRowKey($employeeKey, $date->format('Y-m-d'), $shiftStart);

                    if ($this->option('dry-run')) {
                        continue;
                    }

                    try {
                        $this->upsertScheduleRow($employeeKey, $date->format('Y-m-d'), $shiftStart, $shiftEnd, $crmSubdivisionId, $userId, $subdivisionName);
                        $synced++;
                    } catch (\Exception $e) {
                        $skipped++;
                        Log::warning('Schedule sync error', ['employee' => $employeeKey, 'date' => $date->format('Y-m-d'), 'error' => $e->getMessage()]);
                    }
                }
            } else {
                $rows = $singleDoc['График'] ?? [];
                $this->info('    Rows: '.count($rows));

                foreach ($rows as $row) {
                    $employeeKey = $row['Сотрудник_Key'];
                    $userId = $mappingCache[$employeeKey] ?? null;

                    for ($day = 1; $day <= $daysInMonth; $day++) {
                        $hours = (float) ($row["День{$day}"] ?? 0);
                        if ($hours <= 0) {
                            continue;
                        }

                        $totalEntries++;
                        $date = Carbon::create($year, $month, $day);
                        $shiftStart = Carbon::parse($row['ВремяНачала'])->format('H:i');
                        $shiftEnd = Carbon::parse($row['ВремяОкончания'])->format('H:i');
                        $syncedKeys[] = $this->makeScheduleRowKey($employeeKey, $date->format('Y-m-d'), $shiftStart);

                        if ($this->option('dry-run')) {
                            continue;
                        }

                        try {
                            $this->upsertScheduleRow($employeeKey, $date->format('Y-m-d'), $shiftStart, $shiftEnd, $crmSubdivisionId, $userId, $subdivisionName);
                            $synced++;
                        } catch (\Exception $e) {
                            $skipped++;
                            Log::warning('Schedule sync error', ['employee' => $employeeKey, 'date' => $date->format('Y-m-d'), 'error' => $e->getMessage()]);
                        }
                    }
                }
            }

            if (! $this->option('dry-run') && $crmSubdivisionId !== null) {
                $purged += $this->purgeStaleScheduleRows($crmSubdivisionId, $month, $year, $syncedKeys);
            }
        }

        $this->info("\n=== Schedule sync complete ===");
        $this->info("Total: {$totalEntries}, Synced: {$synced}, Purged: {$purged}, Errors: {$skipped}");
    }

    private function makeScheduleRowKey(string $employeeKey, string $date, string $shiftStart): string
    {
        return $employeeKey.'|'.$date.'|'.Carbon::parse($shiftStart)->format('H:i');
    }

    private function purgeStaleScheduleRows(int $subdivisionId, int $month, int $year, array $syncedKeys): int
    {
        $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $syncedSet = array_fill_keys($syncedKeys, true);
        $deleted = 0;

        $existing = WorkSchedule::where('source', '1c')
            ->where('subdivision_id', $subdivisionId)
            ->whereBetween('date', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
            ->get();

        foreach ($existing as $row) {
            if (! $row->external_employee_id || ! $row->shift_start) {
                continue;
            }

            $key = $this->makeScheduleRowKey(
                $row->external_employee_id,
                $row->date->format('Y-m-d'),
                $row->shift_start
            );

            if (! isset($syncedSet[$key])) {
                $row->delete();
                $deleted++;
            }
        }

        if ($deleted > 0) {
            $this->line("    Purged {$deleted} stale row(s)");
        }

        return $deleted;
    }

    private function backfillScheduleUserIds(string $externalEmployeeId, int $userId): void
    {
        WorkSchedule::where('external_employee_id', $externalEmployeeId)
            ->whereNull('user_id')
            ->update(['user_id' => $userId]);
    }

    private function upsertScheduleRow(
        string $employeeKey,
        string $date,
        string $shiftStart,
        string $shiftEnd,
        ?int $subdivisionId,
        ?int $userId,
        ?string $subdivisionName
    ): void {
        $query = WorkSchedule::where('external_employee_id', $employeeKey)
            ->where('date', $date)
            ->where('shift_start', $shiftStart);

        if ($subdivisionId !== null) {
            $query->where('subdivision_id', $subdivisionId);
        } else {
            $query->whereNull('subdivision_id');
        }

        $existing = $query->first();

        $values = [
            'user_id' => $userId,
            'shift_start' => $shiftStart,
            'shift_end' => $shiftEnd,
            'shift_type' => 'work',
            'source' => '1c',
            'synced_at' => now(),
            'subdivision_name' => $subdivisionName,
            'subdivision_id' => $subdivisionId,
        ];

        if ($existing) {
            $existing->update($values);
        } else {
            WorkSchedule::create(array_merge($values, [
                'external_employee_id' => $employeeKey,
                'date' => $date,
            ]));
        }
    }

    private function loadSubdivisionNames(): array
    {
        $data = $this->odataGet('Catalog_СтруктураПредприятия', [
            '$select' => 'Ref_Key,Description',
            '$filter' => 'DeletionMark eq false',
        ]);

        $result = [];
        foreach ($data['value'] ?? [] as $sub) {
            $result[$sub['Ref_Key']] = $sub['Description'];
        }

        return $result;
    }

    private function transliterate(string $text): string
    {
        if (function_exists('transliterator_transliterate')) {
            return transliterator_transliterate('Russian-Latin/BGN', $text);
        }

        $map = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo', 'ж' => 'zh',
            'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
            'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts',
            'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
            'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Е' => 'E', 'Ё' => 'Yo', 'Ж' => 'Zh',
            'З' => 'Z', 'И' => 'I', 'Й' => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O',
            'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U', 'Ф' => 'F', 'Х' => 'Kh', 'Ц' => 'Ts',
            'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Shch', 'Ъ' => '', 'Ы' => 'Y', 'Ь' => '', 'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya',
        ];

        return strtr($text, $map);
    }
}
