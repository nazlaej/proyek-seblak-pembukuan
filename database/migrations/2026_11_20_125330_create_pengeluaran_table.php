<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengeluaran', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->string('nama', 160);
            $table->string('kategori', 80);
            $table->unsignedBigInteger('nominal');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['tanggal', 'kategori'], 'pengeluaran_tanggal_kategori_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengeluaran');
    }
};
