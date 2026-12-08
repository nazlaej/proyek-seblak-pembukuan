<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalPenjualan extends Model
{
    protected $table = 'jurnal_penjualan';

    protected $fillable = [
        'message_id',
        'order_id',
        'daily_number',
        'nama_menu',
        'jumlah',
        'harga_satuan',
        'total',
        'terjadi_pada',
        'status',
        'alasan_pembatalan',
        'metode_pembayaran',
        'status_pembayaran',
        'sumber_pesanan',
        'nama_pelanggan',
        'status_updated_at',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'harga_satuan' => 'integer',
        'total' => 'integer',
        'terjadi_pada' => 'datetime',
        'order_id' => 'integer',
        'daily_number' => 'integer',
        'status_updated_at' => 'datetime',
    ];
}
