<?php

namespace App\Models;

use App\Models\Concerns\MilikToko;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pembayaran perpanjangan langganan toko lewat Midtrans Core API (QRIS).
 * Lunas HANYA lewat proses() (dari notifikasi bersignature atau cek status ke Midtrans), idempoten.
 */
class TagihanLangganan extends Model
{
    use MilikToko;

    protected $table = 'tagihan_langganan';

    protected $fillable = ['toko_id', 'user_id', 'kode', 'paket', 'bulan', 'jumlah', 'status', 'qr_url', 'kedaluwarsa', 'dibayar_at', 'keterangan'];

    protected $casts = ['jumlah' => 'integer', 'bulan' => 'integer', 'kedaluwarsa' => 'datetime', 'dibayar_at' => 'datetime'];

    public const LABEL = ['pending' => 'Menunggu bayar', 'lunas' => 'Lunas', 'gagal' => 'Gagal / kedaluwarsa'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function midtransAktif(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    private static function midtrans()
    {
        $base = config('services.midtrans.production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        return Http::baseUrl($base)->withBasicAuth((string) config('services.midtrans.server_key'), '')->acceptJson()->timeout(20);
    }

    /** Buat tagihan + QRIS di Midtrans untuk toko aktif. */
    public static function buat(string $paket, int $bulan, User $user): self
    {
        $jumlah = config("paket.daftar.$paket.harga") * $bulan;
        $kode = 'LGN-'.Pengaturan::idAktif().'-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4));

        $res = self::midtrans()->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $kode, 'gross_amount' => $jumlah],
            'qris' => ['acquirer' => config('services.midtrans.qris_acquirer')],
            'item_details' => [[
                'id' => $paket, 'price' => config("paket.daftar.$paket.harga"), 'quantity' => $bulan,
                'name' => 'Langganan '.config("paket.daftar.$paket.nama").' (bulan)',
            ]],
            'custom_expiry' => ['expiry_duration' => 30, 'unit' => 'minute'],
        ])->throw();

        // Midtrans bisa membalas HTTP 200 dengan status_code gagal di body
        throw_unless(in_array($res->json('status_code'), ['200', '201'], true), new \RuntimeException('Midtrans: '.$res->json('status_message', 'gagal membuat QRIS')));

        return static::create([
            'user_id' => $user->id, 'kode' => $kode, 'paket' => $paket, 'bulan' => $bulan, 'jumlah' => $jumlah,
            'qr_url' => collect($res->json('actions'))->firstWhere('name', 'generate-qr-code')['url'] ?? null,
            'kedaluwarsa' => now()->addMinutes(30), // = custom_expiry (expiry_time Midtrans memakai WIB)
        ]);
    }

    /** Signature notifikasi Midtrans: sha512(order_id + status_code + gross_amount + server_key). */
    public static function signatureValid(array $d): bool
    {
        $hitung = hash('sha512', ($d['order_id'] ?? '').($d['status_code'] ?? '').($d['gross_amount'] ?? '').config('services.midtrans.server_key'));

        return self::midtransAktif() && hash_equals($hitung, (string) ($d['signature_key'] ?? ''));
    }

    /** Tanya status langsung ke Midtrans (untuk lokal/dev ketika notifikasi tidak bisa masuk). */
    public function cekMidtrans(): void
    {
        if ($this->status === 'pending' && self::midtransAktif()) {
            $this->proses(self::midtrans()->get("/v2/{$this->kode}/status")->throw()->json());
        }
    }

    /** Terapkan status transaksi Midtrans. Aman dipanggil berkali-kali (hanya pending yang diproses). */
    public function proses(array $d): void
    {
        DB::transaction(function () use ($d) {
            $t = static::withoutGlobalScope('toko')->lockForUpdate()->findOrFail($this->id);
            $status = $d['transaction_status'] ?? null;

            if ($t->status === 'pending' && in_array($status, ['settlement', 'capture'], true) && ($d['fraud_status'] ?? 'accept') === 'accept') {
                if ((int) round((float) ($d['gross_amount'] ?? 0)) !== $t->jumlah) {
                    Log::warning("Tagihan {$t->kode}: nominal Midtrans {$d['gross_amount']} ≠ {$t->jumlah}, diabaikan.");

                    return;
                }

                $t->update(['status' => 'lunas', 'dibayar_at' => now()]);
                Pengaturan::findOrFail($t->toko_id)->perpanjang($t->paket, $t->bulan);
            } elseif ($t->status === 'pending' && in_array($status, ['expire', 'cancel', 'deny', 'failure'], true)) {
                $t->update(['status' => 'gagal']);
            }

            $this->setRawAttributes($t->getAttributes(), true);
        });
    }
}
