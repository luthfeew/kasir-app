<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Username hanya unik di antara user aktif (belum dihapus),
            // sehingga user yang di-soft-delete namanya bisa dipakai lagi.
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_username_unique');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_username_unique_active ON users (username) WHERE deleted_at IS NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS users_username_unique_active');
            DB::statement('ALTER TABLE users ADD CONSTRAINT users_username_unique UNIQUE (username)');
        }
    }
};
