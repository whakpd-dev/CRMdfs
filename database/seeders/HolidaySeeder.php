<?php
namespace Database\Seeders;
use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            ['name' => 'Новый год', 'date' => '2026-01-01', 'recurring' => true],
            ['name' => 'Рождество Христово', 'date' => '2026-01-07', 'recurring' => true],
            ['name' => 'День защитника Отечества', 'date' => '2026-02-23', 'recurring' => true],
            ['name' => 'Международный женский день', 'date' => '2026-03-08', 'recurring' => true],
            ['name' => 'Праздник Весны и Труда', 'date' => '2026-05-01', 'recurring' => true],
            ['name' => 'День Победы', 'date' => '2026-05-09', 'recurring' => true],
            ['name' => 'День России', 'date' => '2026-06-12', 'recurring' => true],
            ['name' => 'День народного единства', 'date' => '2026-11-04', 'recurring' => true],
        ];
        foreach ($holidays as $h) {
            Holiday::firstOrCreate(['name' => $h['name'], 'date' => $h['date']], $h);
        }
    }
}
