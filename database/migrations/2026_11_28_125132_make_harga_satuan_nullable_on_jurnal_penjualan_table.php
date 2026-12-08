<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('jurnal_penjualan', 'harga_satuan')) {
            Schema::table('jurnal_penjualan', function (Blueprint $table): void {
                $table->unsignedBigInteger('harga_satuan')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('jurnal_penjualan', 'harga_satuan')) {
            return;
        }

        if (DB::table('jurnal_penjualan')->whereNull('harga_satuan')->exists()) {
            throw new RuntimeException('harga_satuan berisi nilai null; rollback dibatalkan untuk melindungi data.');
        }

        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->unsignedBigInteger('harga_satuan')->nullable(false)->change();
        });
    }
};
