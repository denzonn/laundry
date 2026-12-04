@extends('layouts.app')

@section('title', 'Bayar Langganan - ' . config('app.name'))
@section('page_title', 'Bayar Langganan')
@section('page_description', 'Scan QRIS dengan e-wallet atau m-banking')

@php
    $paket = config("paket.daftar.{$tagihan->paket}");
    $berlaku = $tagihan->status === 'pending' && $tagihan->kedaluwarsa?->isFuture();
@endphp

@section('content')
    <div class="mx-auto max-w-md">
        <div class="overflow-hidden rounded-3xl bg-white shadow-xl shadow-primary/10 ring-1 ring-slate-100">
            {{-- tiket --}}
            <div class="bg-gradient-to-br from-primary_dark to-primary px-6 py-5 text-white">
                <p class="text-sm text-white/70">{{ $toko->nama_toko }}</p>
                <p class="mt-1 text-xl font-bold">Paket {{ $paket['nama'] ?? $tagihan->paket }} · {{ $tagihan->bulan }} bulan</p>
                <p class="mt-2 text-3xl font-extrabold">Rp {{ number_format($tagihan->jumlah, 0, ',', '.') }}</p>
            </div>

            <div class="relative px-6 pb-6 pt-5 text-center">
                {{-- sobekan tiket --}}
                <span class="absolute -left-3 -top-3 h-6 w-6 rounded-full bg-background"></span>
                <span class="absolute -right-3 -top-3 h-6 w-6 rounded-full bg-background"></span>

                <div id="statePending" class="{{ $berlaku ? '' : 'hidden' }}">
                    @if ($tagihan->qr_url)
                        <img src="{{ $tagihan->qr_url }}" alt="QRIS" class="mx-auto aspect-square w-64 max-w-full rounded-2xl border border-slate-100 p-2">
                    @endif
                    <p class="mt-4 text-sm text-slate-500">Scan dengan GoPay, OVO, DANA, ShopeePay, atau m-banking.</p>
                    <p class="mt-1 text-sm font-medium text-slate-700">
                        Berlaku sampai <span id="sisaWaktu" data-sampai="{{ $tagihan->kedaluwarsa?->toIso8601String() }}">{{ $tagihan->kedaluwarsa?->format('H:i') }}</span>
                    </p>
                    <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1.5 text-xs text-sky-700">
                        <i class="fa-solid fa-circle-notch fa-spin"></i> Menunggu pembayaran, halaman ini otomatis diperbarui
                    </p>
                </div>

                <div id="stateLunas" class="{{ $tagihan->status === 'lunas' ? '' : 'hidden' }}">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-3xl text-emerald-600"><i class="fa-solid fa-check"></i></span>
                    <p class="mt-3 text-lg font-bold text-slate-800">Pembayaran berhasil</p>
                    <p class="mt-1 text-sm text-slate-500">Aktif sampai <b id="aktifSampai">{{ $toko->aktif_sampai?->translatedFormat('d M Y') }}</b></p>
                    <a href="{{ route('dashboard') }}" class="mt-5 flex h-12 items-center justify-center rounded-xl bg-primary font-semibold text-white hover:bg-primary_hover">Ke Dashboard</a>
                </div>

                <div id="stateGagal" class="{{ !$berlaku && $tagihan->status !== 'lunas' ? '' : 'hidden' }}">
                    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-3xl text-slate-400"><i class="fa-solid fa-hourglass-end"></i></span>
                    <p class="mt-3 text-lg font-bold text-slate-800">QR sudah tidak berlaku</p>
                    <p class="mt-1 text-sm text-slate-500">Buat QR baru dari halaman Langganan.</p>
                </div>

                <a href="{{ route('langganan') }}" class="mt-4 inline-flex h-11 items-center gap-2 text-sm font-medium text-primary">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke Langganan
                </a>
            </div>
        </div>
        <p class="mt-3 text-center text-xs text-slate-400">No. tagihan {{ $tagihan->kode }}</p>
    </div>
@endsection

@push('addon-script')
    <script>
        (function () {
            const tampil = (id) => ['statePending', 'stateLunas', 'stateGagal'].forEach(s => document.getElementById(s).classList.toggle('hidden', s !== id));
            const sisaEl = document.getElementById('sisaWaktu');
            const sampai = sisaEl.dataset.sampai ? new Date(sisaEl.dataset.sampai) : null;
            if (document.getElementById('statePending').classList.contains('hidden')) return;

            const timer = setInterval(() => {
                const detik = Math.max(0, Math.floor((sampai - new Date()) / 1000));
                sisaEl.textContent = `${String(Math.floor(detik / 60)).padStart(2, '0')}:${String(detik % 60).padStart(2, '0')}`;
                if (!detik) { clearInterval(timer); clearInterval(poll); tampil('stateGagal'); }
            }, 1000);

            const poll = setInterval(() => {
                $.get('{{ route('langganan.status', $tagihan) }}', (res) => {
                    if (res.status === 'lunas') {
                        clearInterval(poll); clearInterval(timer);
                        document.getElementById('aktifSampai').textContent = res.aktif_sampai;
                        tampil('stateLunas');
                    } else if (res.status === 'gagal') {
                        clearInterval(poll); clearInterval(timer);
                        tampil('stateGagal');
                    }
                });
            }, 5000);
        })();
    </script>
@endpush
