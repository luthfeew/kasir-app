<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_hutangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksis')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('nominal', 15, 0);
            $table->string('catatan')->nullable();
            $table->timestamps();
            $table->index(['transaksi_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('kas', function (Blueprint $table) {
            $table->foreignId('sesi_id')->nullable()->after('user_id')->constrained('sesis')->nullOnDelete();
        });

        Schema::table('transaksis', function (Blueprint $table) {
            $table->string('alasan_batal')->nullable()->after('alasan_refund');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE transaksis DROP CONSTRAINT IF EXISTS transaksis_status_check');
            DB::statement("ALTER TABLE transaksis ADD CONSTRAINT transaksis_status_check CHECK (status IN ('proses', 'selesai', 'pending', 'batal'))");

            // Unique produk hanya untuk baris aktif (belum di-soft-delete),
            // agar nama/SKU produk yang pernah dihapus bisa dipakai lagi.
            DB::statement('ALTER TABLE produks DROP CONSTRAINT IF EXISTS produks_nama_unique');
            DB::statement('ALTER TABLE produks DROP CONSTRAINT IF EXISTS produks_sku_unique');
            DB::statement('CREATE UNIQUE INDEX produks_nama_unique_active ON produks (nama) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX produks_sku_unique_active ON produks (sku) WHERE deleted_at IS NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS produks_nama_unique_active');
            DB::statement('DROP INDEX IF EXISTS produks_sku_unique_active');
            DB::statement('ALTER TABLE produks ADD CONSTRAINT produks_nama_unique UNIQUE (nama)');
            DB::statement('ALTER TABLE produks ADD CONSTRAINT produks_sku_unique UNIQUE (sku)');

            DB::statement('ALTER TABLE transaksis DROP CONSTRAINT IF EXISTS transaksis_status_check');
            DB::statement("ALTER TABLE transaksis ADD CONSTRAINT transaksis_status_check CHECK (status IN ('proses', 'selesai', 'pending'))");
        }

        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn('alasan_batal');
        });

        Schema::table('kas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sesi_id');
        });

        Schema::dropIfExists('pembayaran_hutangs');
    }
};
