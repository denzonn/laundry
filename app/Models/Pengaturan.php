<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Satu baris = satu toko (tenant SaaS). Toko yang sedang dipakai request/job disimpan di $aktif:
 * di-set middleware SetTokoAktif (dari user login), LacakController (dari slug), job, seeder & test.
 */
class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $fillable = [
        'nama_toko', 'alamat', 'no_hp', 'logo', 'footer_struk',
        'ukuran_struk', 'template_wa_masuk', 'template_wa_selesai',
        'poin_aktif', 'rupiah_per_poin', 'nilai_poin',
    ]; // slug, paket, aktif_sampai sengaja tidak fillable: hanya lewat daftar() / perpanjang()

    protected $casts = ['poin_aktif' => 'boolean', 'rupiah_per_poin' => 'integer', 'nilai_poin' => 'integer', 'aktif_sampai' => 'datetime'];

    public static ?self $aktif = null;

    public const DEFAULT = [
        'footer_struk' => 'Terima kasih telah mempercayakan cucian Anda.',
        'template_wa_masuk' => "Halo {nama}, order laundry {kode} sudah kami terima.\nTotal: {total}\nEstimasi selesai: {estimasi}\nLacak: {link}",
        'template_wa_selesai' => "Halo {nama}, laundry {kode} sudah selesai dan siap diambil.\nSisa tagihan: {sisa}\nTerima kasih!",
    ];

    public static function pakai(?self $toko): void
    {
        static::$aktif = $toko;
    }

    /** Toko yang sedang dipakai. Error bila belum ada (mis. dipanggil di halaman publik tanpa toko). */
    public static function toko(): self
    {
        return static::$aktif ?? throw new RuntimeException('Toko aktif belum ditentukan.');
    }

    public static function idAktif(): ?int
    {
        return static::$aktif?->id;
    }

    /** Daftarkan toko baru + owner + data awal (masa trial). */
    public static function daftar(array $toko, array $owner): self
    {
        return DB::transaction(function () use ($toko, $owner) {
            $t = new static(static::DEFAULT + $toko);
            $t->slug = static::slugUnik($toko['nama_toko']);
            $t->paket = config('paket.trial_paket');
            $t->aktif_sampai = now()->addDays(config('paket.trial_hari'))->endOfDay();
            $t->save();

            $sebelumnya = static::$aktif;
            static::pakai($t);
            User::create($owner + ['role' => 'owner']);
            $t->isiDataAwal();
            static::pakai($sebelumnya);

            return $t;
        });
    }

    public static function slugUnik(string $nama): string
    {
        $slug = Str::limit(Str::slug($nama), 50, '') ?: 'toko';

        return static::where('slug', $slug)->exists() ? $slug.'-'.Str::lower(Str::random(4)) : $slug;
    }

    /** Master default untuk toko baru. Toko ini harus sedang aktif (pakai()). */
    public function isiDataAwal(): void
    {
        foreach (['Tunai', 'Transfer', 'QRIS'] as $nama) {
            MetodePembayaran::firstOrCreate(['nama' => $nama]);
        }
        foreach (['Lavender', 'Sakura', 'Ocean Fresh', 'Tanpa Parfum'] as $nama) {
            Parfum::firstOrCreate(['nama' => $nama]);
        }
        foreach (Layanan::DEFAULT as [$nama, $kategori, $satuan, $harga, $durasi]) {
            Layanan::firstOrCreate(['nama' => $nama], compact('kategori', 'satuan', 'harga') + ['durasi_jam' => $durasi]);
        }
        foreach (KategoriPengeluaran::DEFAULT as $nama) {
            KategoriPengeluaran::firstOrCreate(['nama' => $nama]);
        }
        foreach (Bahan::DEFAULT as [$nama, $satuan, $minimum]) {
            Bahan::firstOrCreate(['nama' => $nama], ['satuan' => $satuan, 'stok' => 0, 'stok_minimum' => $minimum]);
        }
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'toko_id');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(TagihanLangganan::class, 'toko_id')->latest('id');
    }

    // ---- langganan ----

    public function aktif(): bool
    {
        return $this->aktif_sampai?->isFuture() ?? false;
    }

    public function sisaHari(): int
    {
        return $this->aktif() ? (int) today()->diffInDays($this->aktif_sampai->copy()->startOfDay()) : 0; // hari kalender
    }

    /** Konfigurasi paket saat ini (config/paket.php). */
    public function paketInfo(): array
    {
        return config("paket.daftar.{$this->paket}") ?? config('paket.daftar.basic');
    }

    public function punyaFitur(string $fitur): bool
    {
        return in_array($fitur, $this->paketInfo()['fitur'], true);
    }

    /** Masih boleh menambah user? (owner + kasir + kurir, termasuk yang nonaktif) */
    public function bisaTambahUser(): bool
    {
        $maks = $this->paketInfo()['maks_user'];

        return $maks === null || User::withoutGlobalScope('toko')->where('toko_id', $this->id)->count() < $maks;
    }

    /** Tambah masa aktif dari sisa yang ada (bukan dari hari ini bila masih aktif). Panggil di dalam transaksi. */
    public function perpanjang(string $paket, int $bulan): void
    {
        $toko = static::lockForUpdate()->findOrFail($this->id);
        $mulai = $toko->aktif() ? $toko->aktif_sampai : now();

        $toko->paket = $paket;
        $toko->aktif_sampai = $mulai->copy()->addMonthsNoOverflow($bulan)->endOfDay();
        $toko->save();

        $this->setRawAttributes($toko->getAttributes(), true);
    }
}
