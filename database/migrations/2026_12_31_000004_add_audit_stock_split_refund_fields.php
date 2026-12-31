<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->integer('stok_minimum')->default(0)->after('satuan');
        });

        Schema::table('inventaris', function (Blueprint $table) {
            $table->string('alasan')->nullable()->after('stok');
            $table->foreignId('user_id')->nullable()->after('alasan')->constrained()->nullOnDelete();
        });

        Schema::table('bayars', function (Blueprint $table) {
            $table->json('pembayaran')->nullable()->after('metode_bayar');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 100);
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('deskripsi');
            $table->json('data')->nullable();
            $table->timestamps();
            $table->index(['model_type', 'model_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');

        Schema::table('bayars', function (Blueprint $table) {
            $table->dropColumn('pembayaran');
        });

        Schema::table('inventaris', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('alasan');
        });

        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn('stok_minimum');
        });
    }
};
