<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Superadmin (pemilik platform): daftar toko pelanggan & perpanjang manual (mis. bayar tunai/transfer). */
class AdminTokoController extends Controller
{
    public function index(Request $request)
    {
        $toko = Pengaturan::query()
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q) => $q->where('nama_toko', 'like', "%$s%")->orWhere('slug', 'like', "%$s%")))
            ->when($request->status === 'aktif', fn ($q) => $q->where('aktif_sampai', '>', now()))
            ->when($request->status === 'habis', fn ($q) => $q->where(fn ($q) => $q->whereNull('aktif_sampai')->orWhere('aktif_sampai', '<=', now())))
            ->withCount('users')
            ->addSelect(['orders_count' => Order::withoutGlobalScope('toko')->selectRaw('count(*)')->whereColumn('orders.toko_id', 'pengaturan.id')])
            ->addSelect(['owner_email' => User::withoutGlobalScope('toko')->select('email')->whereColumn('users.toko_id', 'pengaturan.id')->where('role', 'owner')->orderBy('id')->limit(1)])
            ->orderBy('aktif_sampai')
            ->paginate(20)->withQueryString();

        return view('admin.toko', [
            'toko' => $toko,
            'ringkasan' => [
                'total' => Pengaturan::count(),
                'aktif' => Pengaturan::where('aktif_sampai', '>', now())->count(),
                'habis7' => Pengaturan::whereBetween('aktif_sampai', [now(), now()->addDays(7)])->count(),
            ],
        ]);
    }

    public function perpanjang(Request $request, Pengaturan $toko)
    {
        $data = $request->validate([
            'paket' => ['required', Rule::in(array_keys(config('paket.daftar')))],
            'bulan' => ['required', 'integer', 'min:1', 'max:24'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($toko, $data, $request) {
            $toko->tagihan()->create([
                'user_id' => $request->user()->id,
                'kode' => 'MANUAL-'.$toko->id.'-'.now()->format('ymdHis'),
                'paket' => $data['paket'], 'bulan' => $data['bulan'],
                'jumlah' => config("paket.daftar.{$data['paket']}.harga") * $data['bulan'],
                'status' => 'lunas', 'dibayar_at' => now(),
                'keterangan' => $data['keterangan'] ?: 'Perpanjang manual oleh admin',
            ]);
            $toko->perpanjang($data['paket'], (int) $data['bulan']);
        });

        return back()->with('success', "{$toko->nama_toko} aktif sampai {$toko->aktif_sampai->translatedFormat('d M Y')}.");
    }
}
