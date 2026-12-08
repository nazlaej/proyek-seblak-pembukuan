<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jurnal_penjualan', 'metode_pembayaran')) {
            Schema::table('jurnal_penjualan', function (Blueprint $table): void {
                $table->string('metode_pembayaran', 50)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Data pembayaran historis tidak dihapus saat migration di-rollback.
    }
};
