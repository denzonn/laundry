<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;

/**
 * `langganan`: toko harus masih aktif. `fitur:antar_jemput`: modul harus termasuk paket toko.
 * Web owner → diarahkan ke halaman Langganan; API → 402 / 403 JSON.
 */
class CekLangganan
{
    public function handle(Request $request, Closure $next, ?string $fitur = null)
    {
        $toko = Pengaturan::toko();

        if (! $toko->aktif()) {
            abort_if($request->is('api/*') || $request->expectsJson(), 402, 'Langganan toko sudah habis. Owner dapat memperpanjang di web.');

            return redirect()->route('langganan')->with('warning', 'Langganan toko sudah habis. Perpanjang untuk melanjutkan.');
        }

        if ($fitur && ! $toko->punyaFitur($fitur)) {
            abort_if($request->is('api/*') || $request->expectsJson(), 403, 'Fitur '.config("paket.fitur.$fitur").' tidak termasuk paket '.$toko->paketInfo()['nama'].'.');

            return redirect()->route('langganan')->with('warning', 'Fitur '.config("paket.fitur.$fitur").' tersedia mulai paket Pro.');
        }

        return $next($request);
    }
}
