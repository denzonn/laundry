@extends('layouts.auth')

@section('title', 'Daftar Laundry - ' . config('app.name'))

@php
    $basic = config('paket.daftar.basic');
    $input = 'h-12 w-full rounded-xl border-slate-200 bg-slate-50 px-4 text-base focus:border-primary focus:bg-white focus:ring-primary/20';
@endphp

@section('content')
    <div class="grid min-h-[100dvh] bg-background lg:grid-cols-[1fr_1.1fr]">

        {{-- HERO: alasan mendaftar --}}
        <div class="relative overflow-hidden bg-gradient-to-br from-primary_dark via-primary to-sky-700 px-6 pb-24 pt-10 text-white lg:flex lg:flex-col lg:justify-center lg:px-14 lg:py-16">
            <span class="absolute -right-10 -top-10 h-40 w-40 rounded-full border border-white/20 bg-white/5 lg:h-72 lg:w-72"></span>
            <span class="absolute -bottom-20 -left-16 h-56 w-56 rounded-full bg-sky-400/20 blur-3xl"></span>

            <div class="relative mx-auto max-w-md lg:mx-0">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-3">
                    <img src="{{ asset('icons/icon-192.png') }}" class="h-11 w-11 rounded-2xl bg-white object-contain p-1 shadow-lg" alt="">
                    <span class="text-lg font-bold">{{ config('app.name') }}</span>
                </a>

                <h1 class="mt-8 text-3xl font-extrabold leading-tight lg:text-5xl">
                    Laundry Anda,<br>serba <span class="text-sky-300">digital</span>.
                </h1>
                <p class="mt-3 text-sm text-sky-100/80 lg:text-base">
                    Gratis {{ config('paket.trial_hari') }} hari semua fitur Pro. Setelah itu mulai
                    <b class="text-white">Rp {{ number_format($basic['harga'], 0, ',', '.') }}/bulan</b>. Tanpa kontrak.
                </p>

                <ul class="mt-8 hidden space-y-3 text-sm lg:block">
                    @foreach ([['fa-mobile-screen-button', 'Kasir & kurir pakai aplikasi Android'], ['fa-print', 'Struk printer Bluetooth & nota WhatsApp'], ['fa-chart-line', 'Laporan pendapatan, piutang & laba rugi di web'], ['fa-qrcode', 'Perpanjang langganan pakai QRIS']] as [$ikon, $teks])
                        <li class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 text-sky-200"><i class="fa-solid {{ $ikon }}"></i></span>
                            {{ $teks }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- FORM --}}
        <div class="relative -mt-16 flex justify-center px-4 pb-10 lg:mt-0 lg:items-center lg:px-10">
            <form action="{{ route('daftar.store') }}" method="POST"
                class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-xl shadow-primary/10 ring-1 ring-slate-100 sm:p-8 lg:shadow-none lg:ring-0">
                @csrf
                <span class="inline-flex items-center gap-2 rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                    <i class="fa-solid fa-store"></i> Daftarkan laundry
                </span>
                <h2 class="mt-3 text-2xl font-bold text-slate-800">Mulai dalam 1 menit</h2>

                <fieldset class="mt-6 space-y-4">
                    <legend class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">Laundry</legend>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama laundry</label>
                            <input name="nama_toko" value="{{ old('nama_toko') }}" required placeholder="Laundry Wangi" class="{{ $input }}">
                            @error('nama_toko') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">No HP / WhatsApp</label>
                            <input name="no_hp" value="{{ old('no_hp') }}" required inputmode="tel" placeholder="0812..." class="{{ $input }}">
                            @error('no_hp') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="mt-6 space-y-4">
                    <legend class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-400">Akun owner</legend>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama Anda</label>
                        <input name="name" value="{{ old('name') }}" required autocomplete="name" class="{{ $input }}">
                        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" inputmode="email" class="{{ $input }}">
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                            <input type="password" name="password" required autocomplete="new-password" placeholder="Min. 8 karakter" class="{{ $input }}">
                            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Ulangi password</label>
                            <input type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $input }}">
                        </div>
                    </div>
                </fieldset>

                <button type="submit"
                    class="mt-7 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary font-semibold text-white shadow-lg shadow-primary/25 transition hover:bg-primary_hover active:scale-[0.98]">
                    Daftar & mulai trial <i class="fa-solid fa-arrow-right"></i>
                </button>
                <p class="mt-5 text-center text-sm text-slate-500">
                    Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">Masuk</a>
                </p>
            </form>
        </div>
    </div>
@endsection
