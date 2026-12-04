<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * SaaS: satu baris `pengaturan` = satu toko (tenant). Semua tabel data diberi `toko_id`.
 * Data lama dipindah ke toko pertama; unique per toko, bukan global.
 */
return new class extends Migration
{
    /** Tabel data milik toko. */
    private const TABEL = [
        'layanan', 'pelanggan', 'parfum', 'metode_pembayaran', 'orders', 'order_items', 'order_status_logs',
        'pembayaran', 'kategori_pengeluaran', 'pengeluaran', 'bahan', 'mutasi_bahan', 'riwayat_poin', 'pengiriman',
    ];

    /** unique lama (global) → unique per toko. [tabel, kolom] */
    private const UNIK = [
        ['pelanggan', 'no_hp'], ['parfum', 'nama'], ['metode_pembayaran', 'nama'],
        ['orders', 'kode'], ['kategori_pengeluaran', 'nama'], ['bahan', 'nama'],
    ];

    public function up(): void
    {
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->string('slug', 60)->nullable()->unique()->after('nama_toko');
            $table->string('paket', 20)->default('basic')->after('slug');
            $table->dateTime('aktif_sampai')->nullable()->after('paket');
        });

        // toko pertama untuk data yang sudah ada (bila ada data)
        $ada = DB::table('users')->exists() || DB::table('orders')->exists();
        $tokoId = DB::table('pengaturan')->value('id');
        if (! $tokoId && $ada) {
            $tokoId = DB::table('pengaturan')->insertGetId(['nama_toko' => config('app.name'), 'created_at' => now(), 'updated_at' => now()]);
        }
        if ($tokoId) {
            $nama = DB::table('pengaturan')->where('id', $tokoId)->value('nama_toko');
            DB::table('pengaturan')->where('id', $tokoId)->update([
                'slug' => Str::slug($nama) ?: 'toko-'.$tokoId, 'paket' => 'pro', 'aktif_sampai' => now()->addDays(30),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['superadmin', 'owner', 'kasir', 'kurir'])->default('kasir')->change();
            $table->foreignId('toko_id')->nullable()->after('id')->constrained('pengaturan')->cascadeOnDelete(); // null = superadmin
        });
        DB::table('users')->update(['toko_id' => $tokoId]);

        foreach (self::TABEL as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->foreignId('toko_id')->nullable()->after('id')->constrained('pengaturan')->cascadeOnDelete());
            DB::table($t)->update(['toko_id' => $tokoId]);
            Schema::table($t, fn (Blueprint $table) => $table->unsignedBigInteger('toko_id')->nullable(false)->change());
        }

        foreach (self::UNIK as [$t, $kolom]) {
            Schema::table($t, function (Blueprint $table) use ($kolom) {
                $table->dropUnique([$kolom]);
                $table->unique(['toko_id', $kolom]);
            });
        }

        Schema::create('tagihan_langganan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('toko_id')->constrained('pengaturan')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kode', 50)->unique(); // order_id Midtrans
            $table->string('paket', 20);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedBigInteger('jumlah');
            $table->enum('status', ['pending', 'lunas', 'gagal'])->default('pending');
            $table->string('qr_url', 500)->nullable();
            $table->dateTime('kedaluwarsa')->nullable();
            $table->dateTime('dibayar_at')->nullable();
            $table->string('keterangan')->nullable(); // mis. "Perpanjang manual oleh admin"
            $table->timestamps();
        });
    }

    /** Hanya aman bila baru ada 1 toko (unique global kembali berlaku). Akun superadmin dihapus. */
    public function down(): void
    {
        Schema::dropIfExists('tagihan_langganan');
        DB::table('users')->where('role', 'superadmin')->delete();

        foreach (self::UNIK as [$t, $kolom]) {
            Schema::table($t, function (Blueprint $table) use ($kolom) {
                $table->dropUnique(['toko_id', $kolom]);
                $table->unique($kolom);
            });
        }

        foreach ([...self::TABEL, 'users'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropConstrainedForeignId('toko_id'));
        }

        Schema::table('users', fn (Blueprint $table) => $table->enum('role', ['owner', 'kasir', 'kurir'])->default('kasir')->change());
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'paket', 'aktif_sampai']);
        });
    }
};
