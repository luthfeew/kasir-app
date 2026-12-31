<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->decimal('diskon', 15, 0)->default(0)->after('alasan_batal');
            $table->decimal('diskon_persen', 5, 2)->nullable()->after('diskon');
            $table->string('kode_voucher')->nullable()->after('diskon_persen');
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->enum('tipe', ['persen', 'nominal']);
            $table->decimal('nilai', 15, 0);
            $table->decimal('minimal_belanja', 15, 0)->default(0);
            $table->boolean('aktif')->default(true);
            $table->date('berlaku_sampai')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'manager', 'kasir'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'kasir'))");
        }

        Schema::dropIfExists('vouchers');

        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn(['diskon', 'diskon_persen', 'kode_voucher']);
        });
    }
};
