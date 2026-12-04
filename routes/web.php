<?php

use App\Http\Controllers\AdminTokoController;
use App\Http\Controllers\BahanController;
use App\Http\Controllers\DaftarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LacakController;
use App\Http\Controllers\LanggananController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\MetodePembayaranController;
use App\Http\Controllers\ParfumController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// publik, tanpa login
Route::view('download', 'download')->name('download');

Route::middleware('guest')->group(function () {
    Route::get('daftar', [DaftarController::class, 'create'])->name('daftar');
    Route::post('daftar', [DaftarController::class, 'store'])->middleware('throttle:5,1')->name('daftar.store');
});

// lacak per toko (kode order hanya unik di dalam satu toko)
Route::middleware('throttle:30,1')->group(function () {
    Route::get('lacak/{toko:slug}', [LacakController::class, 'index'])->name('lacak');
    Route::get('lacak/{toko:slug}/{kode}', [LacakController::class, 'show'])->name('lacak.show');
});

/*
| Web = owner (back office: dashboard ringkas, laporan, master, user, pengeluaran, stok, pengaturan, langganan)
| & superadmin (pemilik platform). Operasional (order, pelanggan, antar-jemput, struk) HANYA di aplikasi Android
| (routes/api.php); jangan buat ulang halamannya di web. Login web kasir & kurir ditolak di LoginRequest.
*/
Route::middleware('auth')->group(function () {
    Route::get('profil', [ProfilController::class, 'edit'])->name('profil');
    Route::put('profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('profil/password', [ProfilController::class, 'password'])->name('profil.password');

    Route::middleware('role:superadmin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('toko', [AdminTokoController::class, 'index'])->name('toko');
        Route::post('toko/{toko}/perpanjang', [AdminTokoController::class, 'perpanjang'])->name('toko.perpanjang');
    });

    // langganan tetap bisa dibuka walau masa aktif habis
    Route::middleware('role:owner')->group(function () {
        Route::get('langganan', [LanggananController::class, 'index'])->name('langganan');
        Route::post('langganan', [LanggananController::class, 'bayar'])->name('langganan.bayar');
        Route::get('langganan/{tagihan}', [LanggananController::class, 'show'])->name('langganan.show');
        Route::get('langganan/{tagihan}/status', [LanggananController::class, 'status'])->name('langganan.status');
    });

    Route::middleware(['role:owner', 'langganan'])->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('layanan', [LayananController::class, 'index'])->name('layanan');
        Route::get('layanan/data', [LayananController::class, 'data'])->name('layanan.data');
        Route::post('layanan', [LayananController::class, 'store'])->name('layanan.store');
        Route::put('layanan/{layanan}', [LayananController::class, 'update'])->name('layanan.update');
        Route::patch('layanan/{layanan}/toggle', [LayananController::class, 'toggle'])->name('layanan.toggle');
        Route::delete('layanan/{layanan}', [LayananController::class, 'destroy'])->name('layanan.destroy');

        Route::get('parfum', [ParfumController::class, 'index'])->name('parfum');
        Route::get('parfum/data', [ParfumController::class, 'data'])->name('parfum.data');
        Route::post('parfum', [ParfumController::class, 'store'])->name('parfum.store');
        Route::put('parfum/{parfum}', [ParfumController::class, 'update'])->name('parfum.update');
        Route::patch('parfum/{parfum}/toggle', [ParfumController::class, 'toggle'])->name('parfum.toggle');
        Route::delete('parfum/{parfum}', [ParfumController::class, 'destroy'])->name('parfum.destroy');

        Route::get('metode-pembayaran', [MetodePembayaranController::class, 'index'])->name('metode-pembayaran');
        Route::get('metode-pembayaran/data', [MetodePembayaranController::class, 'data'])->name('metode-pembayaran.data');
        Route::post('metode-pembayaran', [MetodePembayaranController::class, 'store'])->name('metode-pembayaran.store');
        Route::put('metode-pembayaran/{metode}', [MetodePembayaranController::class, 'update'])->name('metode-pembayaran.update');
        Route::patch('metode-pembayaran/{metode}/toggle', [MetodePembayaranController::class, 'toggle'])->name('metode-pembayaran.toggle');
        Route::delete('metode-pembayaran/{metode}', [MetodePembayaranController::class, 'destroy'])->name('metode-pembayaran.destroy');

        Route::get('user', [UserController::class, 'index'])->name('user');
        Route::get('user/data', [UserController::class, 'data'])->name('user.data');
        Route::post('user', [UserController::class, 'store'])->name('user.store');
        Route::put('user/{user}', [UserController::class, 'update'])->name('user.update');
        Route::patch('user/{user}/toggle', [UserController::class, 'toggle'])->name('user.toggle');
        Route::delete('user/{user}', [UserController::class, 'destroy'])->name('user.destroy');

        Route::get('laporan/pendapatan', [LaporanController::class, 'pendapatan'])->name('laporan.pendapatan');
        Route::get('laporan/order', [LaporanController::class, 'order'])->name('laporan.order');
        Route::get('laporan/piutang', [LaporanController::class, 'piutang'])->name('laporan.piutang');
        Route::get('laporan/laba-rugi', [LaporanController::class, 'labaRugi'])->middleware('langganan:laba_rugi')->name('laporan.laba-rugi');

        Route::get('pengeluaran', [PengeluaranController::class, 'index'])->name('pengeluaran');
        Route::get('pengeluaran/data', [PengeluaranController::class, 'data'])->name('pengeluaran.data');
        Route::post('pengeluaran', [PengeluaranController::class, 'store'])->name('pengeluaran.store');
        Route::put('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'update'])->name('pengeluaran.update');
        Route::delete('pengeluaran/{pengeluaran}', [PengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');
        Route::post('pengeluaran/kategori', [PengeluaranController::class, 'kategoriStore'])->name('pengeluaran.kategori.store');
        Route::put('pengeluaran/kategori/{kategori}', [PengeluaranController::class, 'kategoriUpdate'])->name('pengeluaran.kategori.update');
        Route::delete('pengeluaran/kategori/{kategori}', [PengeluaranController::class, 'kategoriDestroy'])->name('pengeluaran.kategori.destroy');

        Route::get('bahan', [BahanController::class, 'index'])->middleware('langganan:stok_bahan')->name('bahan');
        Route::get('bahan/data', [BahanController::class, 'data'])->middleware('langganan:stok_bahan')->name('bahan.data');
        Route::post('bahan', [BahanController::class, 'store'])->middleware('langganan:stok_bahan')->name('bahan.store');
        Route::put('bahan/{bahan}', [BahanController::class, 'update'])->middleware('langganan:stok_bahan')->name('bahan.update');
        Route::delete('bahan/{bahan}', [BahanController::class, 'destroy'])->middleware('langganan:stok_bahan')->name('bahan.destroy');
        Route::post('bahan/{bahan}/mutasi', [BahanController::class, 'mutasi'])->middleware('langganan:stok_bahan')->name('bahan.mutasi');
        Route::get('bahan/{bahan}/riwayat', [BahanController::class, 'riwayat'])->middleware('langganan:stok_bahan')->name('bahan.riwayat');

        Route::get('pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan');
        Route::put('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });
});

require __DIR__.'/auth.php';
