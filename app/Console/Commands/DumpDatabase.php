<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;

class DumpDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'dump:database';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dump database to SQL file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $database = config('database.connections.' . config('database.default') . '.database');
        $file = storage_path('app/dumps/' . $database . '_' . date('Ymd_His') . '.sql');
        File::ensureDirectoryExists(dirname($file));
        $fh = fopen($file, 'w');

        // 1) get list of tables
        $tables = DB::select('SHOW TABLES');
        $key = 'Tables_in_' . $database;

        foreach ($tables as $row) {
            $table = $row->$key;
            $this->info("Dumping table: $table");

            // 2) get CREATE TABLE
            $crt = DB::select("SHOW CREATE TABLE `{$table}`")[0]->{'Create Table'};
            fwrite($fh, "-- -----------------------------\n");
            fwrite($fh, "-- Table structure for `$table`\n");
            fwrite($fh, "-- -----------------------------\n");
            fwrite($fh, $crt . ";\n\n");

            // 3) dump data
            fwrite($fh, "-- Dumping data for `$table`\n");
            DB::table($table)
                ->orderByRaw('1') // ensure deterministic, if you like
                ->chunk(200, function ($rows) use ($fh, $table) {
                    foreach ($rows as $row) {
                        $vals = array_map(function ($v) {
                            if (is_null($v)) return 'NULL';
                            return "'" . addslashes($v) . "'";
                        }, (array) $row);

                        $sql = "INSERT INTO `$table` (`" . implode('`,`', array_keys((array)$row)) . "`) "
                            . "VALUES (" . implode(',', $vals) . ");\n";

                        fwrite($fh, $sql);
                    }
                });
            fwrite($fh, "\n\n");
        }

        fclose($fh);
        $this->info("Database dumped to: {$file}");
    }
}
