<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Pengaturan;
use App\Models\Pengiriman;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Login aplikasi Android: token Sanctum (header `Authorization: Bearer <token>`). */
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        throw_if(! $user || ! Hash::check($data['password'], $user->password), ValidationException::withMessages(['email' => trans('auth.failed')]));
        throw_unless($user->aktif, ValidationException::withMessages(['email' => 'Akun Anda dinonaktifkan. Hubungi owner.']));
        throw_unless($user->toko_id, ValidationException::withMessages(['email' => 'Akun admin platform hanya bisa masuk lewat web.']));

        return response()->json([
            'token' => $user->createToken($data['device_name'])->plainTextToken,
            'user' => $user,
        ]);
    }

    /** User login + info toko + konstanta status, dipanggil saat aplikasi dibuka. */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
            'toko' => $toko = Pengaturan::toko(),
            'langganan' => [
                'aktif' => $toko->aktif(),
                'paket' => $toko->paketInfo()['nama'],
                'aktif_sampai' => $toko->aktif_sampai,
                'sisa_hari' => $toko->sisaHari(),
                'fitur' => $toko->paketInfo()['fitur'], // sembunyikan menu yang tidak ada di sini
            ],
            'status' => [
                'alur' => Order::ALUR,
                'order' => Order::LABEL,
                'bayar' => Order::LABEL_BAYAR,
                'pengiriman' => Pengiriman::LABEL,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }
}
