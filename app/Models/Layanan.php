<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    use MilikToko;

    /** Layanan awal toko baru. [nama, kategori, satuan, harga, durasi_jam] */
    public const DEFAULT = [
        ['Cuci Kering Setrika', 'kiloan', 'kg', 7000, 48],
        ['Cuci Kering', 'kiloan', 'kg', 5000, 24],
        ['Setrika Saja', 'kiloan', 'kg', 4000, 24],
        ['Express 6 Jam', 'kiloan', 'kg', 12000, 6],
        ['Bed Cover', 'satuan', 'pcs', 25000, 72],
        ['Sepatu', 'satuan', 'pasang', 30000, 72],
        ['Karpet', 'satuan', 'm²', 15000, 96],
    ];

    protected $table = 'layanan';

    protected $fillable = ['nama', 'kategori', 'satuan', 'harga', 'durasi_jam', 'aktif'];

    protected $casts = ['harga' => 'integer', 'durasi_jam' => 'integer', 'aktif' => 'boolean'];
}
