<?php

namespace App\Models\Concerns;

use App\Models\Pengaturan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Data milik satu toko. Semua query otomatis dibatasi ke Pengaturan::$aktif,
 * dan bila belum ada toko aktif hasilnya KOSONG (fail-closed, data toko lain tidak pernah bocor).
 * toko_id diisi otomatis saat create. Lintas toko (superadmin, job): withoutGlobalScope('toko').
 */
trait MilikToko
{
    protected static function bootMilikToko(): void
    {
        static::addGlobalScope('toko', function (Builder $q) {
            $id = Pengaturan::idAktif();
            $id ? $q->where($q->qualifyColumn('toko_id'), $id) : $q->whereRaw('1 = 0');
        });

        static::creating(function ($model) {
            $model->toko_id ??= Pengaturan::idAktif() ?? throw new \RuntimeException('Toko aktif belum ditentukan.');
        });
    }

    public function toko(): BelongsTo
    {
        return $this->belongsTo(Pengaturan::class, 'toko_id');
    }
}
