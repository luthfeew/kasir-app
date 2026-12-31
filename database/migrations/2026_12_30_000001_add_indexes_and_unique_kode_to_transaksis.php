<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->unique('kode');
            $table->index(['user_id', 'status']);
            $table->index('waktu_transaksi');
        });

        Schema::table('transaksi_details', function (Blueprint $table) {
            $table->index(['transaksi_id', 'produk_id']);
        });

        Schema::table('inventaris', function (Blueprint $table) {
            $table->index(['produk_id', 'transaksi_id']);
        });

        Schema::table('kas', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('sesis', function (Blueprint $table) {
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropIndex(['waktu_transaksi']);
        });

        Schema::table('transaksi_details', function (Blueprint $table) {
            $table->dropIndex(['transaksi_id', 'produk_id']);
        });

        Schema::table('inventaris', function (Blueprint $table) {
            $table->dropIndex(['produk_id', 'transaksi_id']);
        });

        Schema::table('kas', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('sesis', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'status']);
        });
    }
};
