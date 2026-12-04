<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;

class MetodePembayaran extends Model
{
    use MilikToko;

    protected $table = 'metode_pembayaran';

    protected $fillable = ['nama', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];
}
