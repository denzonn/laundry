<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;

class Parfum extends Model
{
    use MilikToko;

    protected $table = 'parfum';

    protected $fillable = ['nama', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];
}
