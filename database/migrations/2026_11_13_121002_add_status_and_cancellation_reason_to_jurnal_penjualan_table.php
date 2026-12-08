<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unique('order_id', 'jurnal_penjualan_order_id_unique');
            $table->string('status')->nullable();
            $table->index('status', 'jurnal_penjualan_status_index');
            $table->text('alasan_pembatalan')->nullable();
            $table->string('sumber_pesanan')->nullable();
            $table->timestamp('status_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jurnal_penjualan', function (Blueprint $table): void {
            $table->dropUnique('jurnal_penjualan_order_id_unique');
            $table->dropIndex('jurnal_penjualan_status_index');
            $table->dropColumn([
                'order_id',
                'status',
                'alasan_pembatalan',
                'sumber_pesanan',
                'status_updated_at',
            ]);
        });
    }
};
