<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\TagihanLangganan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/** Owner: lihat status & perpanjang langganan (QRIS Midtrans). Bisa dibuka walau langganan habis. */
class LanggananController extends Controller
{
    public function index()
    {
        return view('langganan.index', [
            'toko' => $toko = Pengaturan::toko(),
            'paket' => config('paket.daftar'),
            'jumlahUser' => $toko->users()->count(),
            'riwayat' => TagihanLangganan::where(fn ($q) => $q->where('status', '!=', 'pending')->orWhere('kedaluwarsa', '>', now()))
                ->with('user:id,name')->latest('id')->limit(12)->get(),
            'online' => TagihanLangganan::midtransAktif(),
        ]);
    }

    public function bayar(Request $request)
    {
        $data = $request->validate([
            'paket' => ['required', Rule::in(array_keys(config('paket.daftar')))],
            'bulan' => ['required', 'integer', Rule::in(config('paket.bulan'))],
        ]);

        abort_unless(TagihanLangganan::midtransAktif(), 422, 'Pembayaran online belum dikonfigurasi. Hubungi admin.');

        // QR yang masih berlaku untuk pilihan yang sama dipakai ulang (owner menekan Bayar dua kali)
        $tagihan = TagihanLangganan::where('status', 'pending')->where('kedaluwarsa', '>', now()->addMinutes(2))
            ->where('paket', $data['paket'])->where('bulan', $data['bulan'])->latest('id')->first();

        try {
            $tagihan ??= TagihanLangganan::buat($data['paket'], (int) $data['bulan'], $request->user());
        } catch (Throwable $e) {
            Log::error('Midtrans charge gagal: '.$e->getMessage());

            return back()->with('error', 'Gagal membuat QRIS. Coba beberapa saat lagi.');
        }

        return redirect()->route('langganan.show', $tagihan);
    }

    public function show(TagihanLangganan $tagihan)
    {
        return view('langganan.show', ['tagihan' => $tagihan, 'toko' => Pengaturan::toko()]);
    }

    /** Dipolling halaman QR. Status juga ditanyakan ke Midtrans agar jalan di lokal tanpa notifikasi masuk. */
    public function status(TagihanLangganan $tagihan)
    {
        try {
            $tagihan->cekMidtrans();
        } catch (Throwable $e) {
            Log::warning("Cek status {$tagihan->kode}: {$e->getMessage()}");
        }

        return response()->json([
            'status' => $tagihan->status,
            'label' => TagihanLangganan::LABEL[$tagihan->status],
            'aktif_sampai' => Pengaturan::toko()->fresh()->aktif_sampai?->translatedFormat('d M Y'),
        ]);
    }

    /** Webhook Midtrans (routes/api.php, tanpa login & CSRF). */
    public function notifikasi(Request $request)
    {
        abort_unless(TagihanLangganan::signatureValid($request->all()), 403, 'Signature tidak valid.');

        $tagihan = TagihanLangganan::withoutGlobalScope('toko')->where('kode', $request->input('order_id'))->first();
        $tagihan?->proses($request->all());

        return response()->json(['message' => 'ok']);
    }
}
