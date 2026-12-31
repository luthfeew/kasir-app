<?php

namespace Database\Seeders;

use App\Models\Inventaris;
use App\Models\Pelanggan;
use App\Models\Produk;
use App\Models\ProdukKategori;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'nama' => 'Owner',
                'alamat' => '-',
                'telepon' => '-',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'nama' => 'Kasir',
                'alamat' => '-',
                'telepon' => '-',
                'password' => Hash::make('password'),
                'role' => 'kasir',
            ]
        );

        if (ProdukKategori::count() === 0) {
            $this->call(ProdukKategoriSeeder::class);
        }

        if (Pelanggan::count() === 0) {
            Pelanggan::create([
                'nama' => 'Pelanggan Umum',
                'alamat' => '-',
                'telepon' => '-',
            ]);
        }

        if (Produk::count() === 0) {
            $kategori = ProdukKategori::first();
            $produk = Produk::create([
                'produk_kategori_id' => $kategori?->id,
                'nama' => 'Contoh Produk',
                'sku' => 'SKU-001',
                'harga_beli' => 8000,
                'harga_jual' => 10000,
                'harga_pelanggan' => 9500,
                'satuan' => 'pcs',
            ]);

            Inventaris::create([
                'produk_id' => $produk->id,
                'stok' => 50,
            ]);
        }
    }
}
