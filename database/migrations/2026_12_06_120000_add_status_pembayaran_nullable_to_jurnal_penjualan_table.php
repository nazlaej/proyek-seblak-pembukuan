<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah kolom status_pembayaran (varchar 20, nullable) pada jurnal_penjualan.
     *
     * Idempoten terhadap migration lain yang mungkin sudah lebih dulu membuat
     * kolom yang sama: bila kolom sudah ada, hanya tipe kolom itu yang
     * dinormalkan ke varchar(20) nullable. Kolom lain tidak disentuh.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('jurnal_penjualan', 'status_pembayaran')) {
            Schema::table('jurnal_penjualan', function (Blueprint $table): void {
                $table->string('status_pembayaran', 20)->nullable();
            });

            return;
        }

        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->string('status_pembayaran', 20)->nullable()->change();
        });
    }

    /**
     * Hanya menghapus kolom status_pembayaran.
     */
    public function down(): void
    {
        if (Schema::hasColumn('jurnal_penjualan', 'status_pembayaran')) {
            Schema::table('jurnal_penjualan', function (Blueprint $table): void {
                $table->dropColumn('status_pembayaran');
            });
        }
    }
};
