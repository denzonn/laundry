<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;

/**
 * Toko aktif = toko milik user yang login (null untuk superadmin). Dipasang di grup web & api,
 * dan diprioritaskan sebelum SubstituteBindings agar route model binding ikut terbatas ke toko ini.
 * Request tamu tidak mengubahnya: di PHP-FPM state statis selalu kosong di awal request.
 * ponytail: bila pindah ke Octane (proses hidup lama), reset Pengaturan::pakai(null) di awal setiap request.
 */
class SetTokoAktif
{
    public function handle(Request $request, Closure $next)
    {
        if ($user = $request->user()) {
            Pengaturan::pakai(Pengaturan::find($user->toko_id)); // selalu segar, bukan relasi ter-cache
        }

        return $next($request);
    }
}
