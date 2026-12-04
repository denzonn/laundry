@extends('layouts.app')

@section('title', 'Langganan - ' . config('app.name'))
@section('page_title', 'Langganan')
@section('page_description', 'Status paket & perpanjangan lewat QRIS')

@php
    $rp = fn($v) => 'Rp ' . number_format($v, 0, ',', '.');
    $info = $toko->paketInfo();
    $aktif = $toko->aktif();
    $sisa = $toko->sisaHari();
    $habisSegera = $aktif && $sisa <= 7;
@endphp

@section('content')
    {{-- STATUS --}}
    <div class="relative overflow-hidden rounded-2xl p-5 text-white md:p-7 {{ $aktif ? 'bg-gradient-to-br from-primary_dark via-primary to-sky-700' : 'bg-gradient-to-br from-red-700 to-red-500' }}">
        <span class="absolute -right-8 -top-8 h-36 w-36 rounded-full border border-white/15 bg-white/5"></span>
        <div class="relative flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-sm text-white/70"><i class="fa-solid fa-crown mr-1"></i>Paket saat ini</p>
                <p class="mt-1 text-3xl font-extrabold">{{ $info['nama'] }}</p>
                <p class="mt-1 text-sm text-white/80">
                    @if ($aktif)
                        Aktif sampai <b>{{ $toko->aktif_sampai->translatedFormat('d M Y') }}</b> · sisa {{ $sisa }} hari
                    @else
                        Langganan <b>habis</b>{{ $toko->aktif_sampai ? ' sejak ' . $toko->aktif_sampai->translatedFormat('d M Y') : '' }}. Kasir & kurir tidak bisa memakai aplikasi.
                    @endif
                </p>
            </div>
            <div class="grid grid-cols-2 gap-2 text-sm md:w-72">
                <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                    <p class="text-[11px] text-white/60">User</p>
                    <p class="font-bold">{{ $jumlahUser }} / {{ $info['maks_user'] ?? '∞' }}</p>
                </div>
                <div class="rounded-xl bg-white/10 px-3 py-2 ring-1 ring-white/15">
                    <p class="text-[11px] text-white/60">Masa aktif</p>
                    <p class="font-bold">{{ $aktif ? $sisa . ' hari' : 'Habis' }}</p>
                </div>
            </div>
        </div>
        @if ($habisSegera)
            <p class="relative mt-4 rounded-xl bg-amber-300/90 px-3 py-2 text-sm font-medium text-amber-950">
                <i class="fa-solid fa-hourglass-half mr-1"></i> Masa aktif tinggal {{ $sisa }} hari. Perpanjang sekarang; sisa hari tetap dihitung.
            </p>
        @endif
    </div>

    {{-- PILIH PAKET --}}
    <form action="{{ route('langganan.bayar') }}" method="POST" class="mt-6" id="formBayar">
        @csrf
        <h2 class="mb-3 text-lg font-bold text-slate-800">Perpanjang / ganti paket</h2>

        <div class="grid gap-3 md:grid-cols-3">
            @foreach ($paket as $kode => $p)
                <label class="group relative cursor-pointer">
                    <input type="radio" name="paket" value="{{ $kode }}" data-harga="{{ $p['harga'] }}" class="peer sr-only" @checked(old('paket', $toko->paket) === $kode)>
                    <div class="h-full rounded-2xl border-2 border-slate-200 bg-white p-5 transition peer-checked:border-primary peer-checked:shadow-lg peer-checked:shadow-primary/10 hover:border-primary/40">
                        @if ($kode === 'pro')
                            <span class="absolute -top-2.5 right-4 rounded-full bg-primary px-2.5 py-0.5 text-[11px] font-semibold text-white">Paling pas</span>
                        @endif
                        <div class="flex items-center justify-between">
                            <p class="font-bold text-slate-800">{{ $p['nama'] }}</p>
                            @if ($kode === $toko->paket)
                                <span class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px] font-semibold text-primary">Paket Anda</span>
                            @endif
                        </div>
                        <p class="mt-2"><span class="text-2xl font-extrabold text-primary">{{ $rp($p['harga']) }}</span><span class="text-sm text-slate-400">/bulan</span></p>
                        <p class="mt-2 text-sm text-slate-500">{{ $p['keterangan'] }}</p>
                        <ul class="mt-3 space-y-1.5 text-sm">
                            <li class="text-slate-600"><i class="fa-solid fa-users w-5 text-primary"></i>{{ $p['maks_user'] ? 'Maks. ' . $p['maks_user'] . ' user' : 'User tanpa batas' }}</li>
                            @foreach (config('paket.fitur') as $f => $label)
                                <li class="{{ in_array($f, $p['fitur'], true) ? 'text-slate-600' : 'text-slate-300 line-through' }}">
                                    <i class="fa-solid {{ in_array($f, $p['fitur'], true) ? 'fa-check text-emerald-600' : 'fa-xmark' }} w-5"></i>{{ $label }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </label>
            @endforeach
        </div>

        <div class="mt-4 flex flex-col gap-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 md:flex-row md:items-center md:justify-between md:p-5">
            <div>
                <p class="mb-2 text-sm font-medium text-slate-600">Lama perpanjangan</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (config('paket.bulan') as $b)
                        <label class="cursor-pointer">
                            <input type="radio" name="bulan" value="{{ $b }}" class="peer sr-only" @checked((int) old('bulan', 1) === $b)>
                            <span class="flex h-11 items-center rounded-xl border border-slate-200 px-4 text-sm font-medium text-slate-600 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white">{{ $b }} bulan</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="md:text-right">
                <p class="text-sm text-slate-500">Total bayar</p>
                <p class="text-2xl font-extrabold text-slate-800" id="totalBayar">-</p>
                <button type="submit" @disabled(!$online)
                    class="mt-2 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary px-6 font-semibold text-white shadow-lg shadow-primary/25 hover:bg-primary_hover disabled:cursor-not-allowed disabled:opacity-50 md:w-auto">
                    <i class="fa-solid fa-qrcode"></i> Bayar dengan QRIS
                </button>
            </div>
        </div>
        @unless ($online)
            <p class="mt-2 text-sm text-amber-700"><i class="fa-solid fa-circle-info mr-1"></i>Pembayaran online belum aktif. Hubungi admin untuk perpanjang manual.</p>
        @endunless
        @error('paket') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
    </form>

    {{-- RIWAYAT --}}
    <h2 class="mb-3 mt-8 text-lg font-bold text-slate-800">Riwayat pembayaran</h2>
    @forelse ($riwayat as $t)
        <a href="{{ $t->status === 'pending' ? route('langganan.show', $t) : '#' }}"
            class="mb-2 flex items-center gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100 {{ $t->status === 'pending' ? 'hover:ring-primary/30' : 'pointer-events-none' }}">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl
                {{ ['lunas' => 'bg-emerald-100 text-emerald-700', 'pending' => 'bg-amber-100 text-amber-700', 'gagal' => 'bg-slate-100 text-slate-400'][$t->status] }}">
                <i class="fa-solid {{ ['lunas' => 'fa-check', 'pending' => 'fa-qrcode', 'gagal' => 'fa-xmark'][$t->status] }}"></i>
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate font-semibold text-slate-800">{{ config("paket.daftar.{$t->paket}.nama", $t->paket) }} · {{ $t->bulan }} bulan</p>
                <p class="truncate text-xs text-slate-400">{{ $t->created_at->translatedFormat('d M Y H:i') }} · {{ $t->keterangan ?? $t->kode }}</p>
            </div>
            <div class="text-right">
                <p class="font-bold text-slate-800">{{ $rp($t->jumlah) }}</p>
                <p class="text-xs text-slate-500">{{ \App\Models\TagihanLangganan::LABEL[$t->status] }}</p>
            </div>
        </a>
    @empty
        <div class="rounded-2xl border-2 border-dashed border-slate-200 p-8 text-center text-slate-400">
            <i class="fa-solid fa-receipt text-3xl"></i>
            <p class="mt-2 text-sm">Belum ada pembayaran. Masa trial dimulai saat toko didaftarkan.</p>
        </div>
    @endforelse
@endsection

@push('addon-script')
    <script>
        const formBayar = document.getElementById('formBayar');
        function hitungTotal() {
            const paket = formBayar.querySelector('[name=paket]:checked');
            const bulan = formBayar.querySelector('[name=bulan]:checked');
            document.getElementById('totalBayar').textContent = paket && bulan ? formatRupiah(paket.dataset.harga * bulan.value) : '-';
        }
        formBayar.addEventListener('change', hitungTotal);
        hitungTotal();
    </script>
@endpush
