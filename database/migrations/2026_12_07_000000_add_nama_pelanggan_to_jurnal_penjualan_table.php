<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah kolom nama_pelanggan (varchar 255, nullable) pada jurnal_penjualan.
     *
     * Hanya menambah kolom; kolom lain tidak disentuh.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('jurnal_penjualan', 'nama_pelanggan')) {
            Schema::table('jurnal_penjualan', function (Blueprint $table): void {
                $table->string('nama_pelanggan', 255)->nullable();
            });
        }
    }

    /**
     * Hanya menghapus kolom nama_pelanggan.
     */
    public function down(): void
    {
        if (Schema::hasColumn('jurnal_penjualan', 'nama_pelanggan')) {
            Schema::table('jurnal_penjualan', function (Blueprint $table): void {
                $table->dropColumn('nama_pelanggan');
            });
        }
    }
};
