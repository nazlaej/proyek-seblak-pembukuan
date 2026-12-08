<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            // Nomor tampilan harian dari Pesanan; order_id tetap kunci internal.
            $table->unsignedInteger('daily_number')->nullable()->after('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->dropColumn('daily_number');
        });
    }
};
