<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanggananController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\MetodePembayaranController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ParfumController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\PengirimanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| API aplikasi Android. Memakai controller yang SAMA dengan web (aturan bisnis satu tempat);
| method yang di web mengembalikan view/back() otomatis membalas JSON untuk /api/* (Controller::tampil/sukses).
| Auth: POST /api/v1/login → token, lalu header `Authorization: Bearer <token>` + `Accept: application/json`.
| Upload file (foto/logo/bukti): POST multipart + field `_method=PUT`.
| Langganan habis → 402, fitur di luar paket → 403 (lihat `langganan` di GET /me).
| Daftar lengkap & contoh: docs/api.md
*/

// Notifikasi pembayaran langganan dari Midtrans (tanpa login, diverifikasi signature_key)
Route::post('midtrans/notifikasi', [LanggananController::class, 'notifikasi'])->name('midtrans.notifikasi');

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::put('profil', [ProfilController::class, 'update'])->name('profil.update');
        Route::put('profil/password', [ProfilController::class, 'password'])->name('profil.password');

        // kurir (me, logout, profil tetap bisa walau langganan habis → app menampilkan pesan dari 402)
        Route::get('tugas', [PengirimanController::class, 'tugas'])->middleware(['role:kurir', 'langganan:antar_jemput'])->name('tugas');
        Route::patch('pengiriman/{pengiriman}/status', [PengirimanController::class, 'status'])->middleware('langganan:antar_jemput')->name('pengiriman.status');

        Route::middleware(['role:owner,kasir', 'langganan'])->group(function () {
            Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

            Route::get('pelanggan', [PelangganController::class, 'data'])->name('pelanggan');
            Route::post('pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
            Route::put('pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
            Route::delete('pelanggan/{pelanggan}', [PelangganController::class, 'destroy'])->name('pelanggan.destroy');
            Route::get('pelanggan/{pelanggan}/orders', [PelangganController::class, 'orders'])->name('pelanggan.orders');

            Route::get('order', [OrderController::class, 'data'])->name('order');
            Route::get('order/form', [OrderController::class, 'create'])->name('order.form'); // master aktif untuk form order baru
            Route::post('order', [OrderController::class, 'store'])->name('order.store');
            Route::get('order/{order}', [OrderController::class, 'show'])->name('order.show');
            Route::get('order/{order}/struk', [OrderController::class, 'struk'])->name('order.struk');
            Route::patch('order/{order}/status', [OrderController::class, 'status'])->name('order.status');
            Route::post('order/{order}/bayar', [OrderController::class, 'bayar'])->name('order.bayar');

            Route::get('pengiriman', [PengirimanController::class, 'index'])->middleware('langganan:antar_jemput')->name('pengiriman');
            Route::post('order/{order}/pengiriman', [PengirimanController::class, 'store'])->middleware('langganan:antar_jemput')->name('pengiriman.store');
            Route::put('pengiriman/{pengiriman}', [PengirimanController::class, 'update'])->middleware('langganan:antar_jemput')->name('pengiriman.update');
        });

        Route::middleware(['role:owner', 'langganan'])->group(function () {
            Route::get('layanan', [LayananController::class, 'data'])->name('layanan');
            Route::post('layanan', [LayananController::class, 'store'])->name('layanan.store');
            Route::put('layanan/{layanan}', [LayananController::class, 'update'])->name('layanan.update');
            Route::patch('layanan/{layanan}/toggle', [LayananController::class, 'toggle'])->name('layanan.toggle');
            Route::delete('layanan/{layanan}', [LayananController::class, 'destroy'])->name('layanan.destroy');

            Route::get('parfum', [ParfumController::class, 'data'])->name('parfum');
            Route::post('parfum', [ParfumController::class, 'store'])->name('parfum.store');
            Route::put('parfum/{parfum}', [ParfumController::class, 'update'])->name('parfum.update');
            Route::patch('parfum/{parfum}/toggle', [ParfumController::class, 'toggle'])->name('parfum.toggle');
            Route::delete('parfum/{parfum}', [ParfumController::class, 'destroy'])->name('parfum.destroy');

            Route::get('metode-pembayaran', [MetodePembayaranController::class, 'data'])->name('metode-pembayaran');
            Route::post('metode-pembayaran', [MetodePembayaranController::class, 'store'])->name('metode-pembayaran.store');
            Route::put('metode-pembayaran/{metode}', [MetodePembayaranController::class, 'update'])->name('metode-pembayaran.update');
            Route::patch('metode-pembayaran/{metode}/toggle', [MetodePembayaranController::class, 'toggle'])->name('metode-pembayaran.toggle');
            Route::delete('metode-pembayaran/{metode}', [MetodePembayaranController::class, 'destroy'])->name('metode-pembayaran.destroy');

            Route::get('user', [UserController::class, 'data'])->name('user');
            Route::post('user', [UserController::class, 'store'])->name('user.store');
            Route::put('user/{user}', [UserController::class, 'update'])->name('user.update');
            Route::patch('user/{user}/toggle', [UserController::class, 'toggle'])->name('user.toggle');
            Route::delete('user/{user}', [UserController::class, 'destroy'])->name('user.destroy');

            Route::get('laporan/pendapatan', [LaporanController::class, 'pendapatan'])->name('laporan.pendapatan');
            Route::get('laporan/order', [LaporanController::class, 'order'])->name('laporan.order');
            Route::get('laporan/piutang', [LaporanController::class, 'piutang'])->name('laporan.piutang');
            Route::get('laporan/laba-rugi', [LaporanController::class, 'labaRugi'])->middleware('langganan:laba_rugi')->name('laporan.laba-rugi');

            Route::get('pengeluaran', [PengeluaranController::class, 'data'])->name('pengeluaran');
            Route::post('pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');
            Route::put('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'update'])->name('pengeluaran.update');
            Route::delete('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');
            Route::post('pengeluaran/kategori', [PengeluaranController::class, 'kategoriStore'])->name('pengeluaran.kategori.store');
            Route::put('pengeluaran/kategori/{kategori}', [PengeluaranController::class, 'kategoriUpdate'])->name('pengeluaran.kategori.update');
            Route::delete('pengeluaran/kategori/{kategori}', [PengeluaranController::class, 'kategoriDestroy'])->name('pengeluaran.kategori.destroy');

            Route::get('bahan', [BahanController::class, 'data'])->middleware('langganan:stok_bahan')->name('bahan');
            Route::post('bahan', [BahanController::class, 'store'])->middleware('langganan:stok_bahan')->name('bahan.store');
            Route::put('bahan/{bahan}', [BahanController::class, 'update'])->middleware('langganan:stok_bahan')->name('bahan.update');
            Route::delete('bahan/{bahan}', [BahanController::class, 'destroy'])->middleware('langganan:stok_bahan')->name('bahan.destroy');
            Route::post('bahan/{bahan}/mutasi', [BahanController::class, 'mutasi'])->middleware('langganan:stok_bahan')->name('bahan.mutasi');
            Route::get('bahan/{bahan}/riwayat', [BahanController::class, 'riwayat'])->middleware('langganan:stok_bahan')->name('bahan.riwayat');

            Route::get('pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
            Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
        });
    });
});
