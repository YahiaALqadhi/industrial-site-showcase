<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // The initial SQLite schema already uses RESTRICT.
            return;
        }

        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException(
                'Category constraint migration requires MySQL.'
            );
        }

        // Use a new constraint name to avoid duplicate-key
        // errors when replacing the existing foreign key.
        DB::statement('
            ALTER TABLE products
            DROP FOREIGN KEY products_category_id_foreign,
            ADD CONSTRAINT products_category_id_restrict_foreign
                FOREIGN KEY (category_id)
                REFERENCES categories (id)
                ON DELETE RESTRICT
        ');
    }

    public function down(): void
    {
        // Retain the data-protecting restriction on rollback.
    }
};