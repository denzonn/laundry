<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/** Pendaftaran toko baru (SaaS): toko + akun owner + data awal, langsung masa trial. */
class DaftarController extends Controller
{
    public function create()
    {
        return view('auth.daftar');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_toko' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['nama_toko' => 'nama laundry', 'name' => 'nama Anda', 'no_hp' => 'no HP']);

        $toko = Pengaturan::daftar(
            ['nama_toko' => $data['nama_toko'], 'no_hp' => $data['no_hp']],
            ['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'no_hp' => $data['no_hp']],
        );

        Auth::login(User::where('email', $data['email'])->firstOrFail());
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', "Selamat datang! Trial paket {$toko->paketInfo()['nama']} aktif sampai {$toko->aktif_sampai->translatedFormat('d M Y')}.");
    }
}
