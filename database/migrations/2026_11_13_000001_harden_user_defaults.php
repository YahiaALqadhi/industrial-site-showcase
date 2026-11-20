<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // Fresh SQLite databases receive these defaults from the create migration.
            $columns = collect(DB::select('PRAGMA table_info(users)'))->keyBy('name');
            if ($columns['role']->dflt_value !== "'support'" || (int) $columns['is_active']->dflt_value !== 0) {
                throw new RuntimeException('Existing SQLite databases require a reviewed defaults migration.');
            }

            return;
        }

        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('User defaults migration requires MySQL.');
        }

        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'support', ALTER COLUMN is_active SET DEFAULT 0");
    }

    public function down(): void
    {
        // Keep safe defaults on rollback; no existing account data was changed.
    }
};
