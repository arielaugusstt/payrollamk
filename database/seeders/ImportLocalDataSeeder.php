<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportLocalDataSeeder extends Seeder
{
    /**
     * Tables to import in strict relational dependency order.
     */
    protected array $tables = [
        'users',
        'incentive_settings',
        'outlets',
        'outlet_aliases',
        'spgs',
        'monthly_data_periods',
        'bank_presensi_daily',
        'bank_omzet_daily',
        'payroll_tasks',
        'task_date_multipliers',
        'salary_records',
        'salary_daily_logs',
        'incentive_records',
        'incentive_daily_logs',
    ];

    /**
     * Run database seeds from local exported JSON dataset.
     */
    public function run(): void
    {
        $dataDir = database_path('seeders/data');

        if (!is_dir($dataDir)) {
            $this->command?->error("Directory {$dataDir} tidak ditemukan.");
            return;
        }

        $this->command?->info("🚀 Memulai import data dari {$dataDir}...");

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($this->tables as $table) {
                $filePath = $dataDir . '/' . $table . '.json';

                if (!file_exists($filePath)) {
                    $this->command?->warn("⚠️ File {$table}.json tidak ditemukan, lewati.");
                    continue;
                }

                $jsonContent = file_get_contents($filePath);
                $records = json_decode($jsonContent, true);

                if (!is_array($records)) {
                    $this->command?->error("❌ Gagal membaca format JSON pada {$table}.json");
                    continue;
                }

                // Truncate existing data to prevent duplicate key collisions
                DB::table($table)->truncate();

                if (!empty($records)) {
                    // Insert in chunks of 250 to avoid MySQL max_allowed_packet / memory spikes
                    foreach (array_chunk($records, 250) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }

                $this->command?->info("✅ Berhasil import {$table} (" . count($records) . " records)");
            }

            $this->command?->info("🎉 Seluruh data lokal berhasil di-import ke database!");
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
}
