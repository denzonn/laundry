@extends('layouts.app')

@section('title', 'Toko Pelanggan - ' . config('app.name'))
@section('page_title', 'Toko Pelanggan')
@section('page_description', 'Semua laundry yang berlangganan')
@section('no_bottom_nav', true)

@php
    $status = function ($t) {
        if (!$t->aktif_sampai || $t->aktif_sampai->isPast()) {
            return ['Habis', 'bg-red-100 text-red-700'];
        }
        return $t->aktif_sampai->lte(now()->addDays(7)) ? ['≤ 7 hari', 'bg-amber-100 text-amber-700'] : ['Aktif', 'bg-emerald-100 text-emerald-700'];
    };
@endphp

@section('content')
    {{-- RINGKASAN --}}
    <div class="grid grid-cols-3 gap-3">
        @foreach ([['Toko', $ringkasan['total'], 'fa-store', 'text-primary bg-primary/10'], ['Aktif', $ringkasan['aktif'], 'fa-circle-check', 'text-emerald-700 bg-emerald-100'], ['Habis ≤ 7 hari', $ringkasan['habis7'], 'fa-hourglass-half', 'text-amber-700 bg-amber-100']] as [$label, $angka, $ikon, $warna])
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $warna }}"><i class="fa-solid {{ $ikon }}"></i></span>
                <p class="mt-3 text-2xl font-bold text-slate-800">{{ $angka }}</p>
                <p class="text-xs text-slate-500">{{ $label }}</p>
            </div>
        @endforeach
    </div>

    {{-- FILTER --}}
    <form class="mt-5 flex flex-col gap-2 sm:flex-row">
        <input name="search" value="{{ request('search') }}" placeholder="Cari nama / slug toko" class="h-11 flex-1 rounded-xl border-slate-200 text-base md:text-sm">
        <select name="status" class="h-11 rounded-xl border-slate-200 text-base md:text-sm">
            <option value="">Semua status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="habis" @selected(request('status') === 'habis')>Habis</option>
        </select>
        <button class="h-11 rounded-xl bg-primary px-5 text-sm font-semibold text-white hover:bg-primary_hover">Filter</button>
    </form>

    {{-- DAFTAR (kartu di HP, tabel di tablet/desktop) --}}
    <div class="mt-4 space-y-3 md:hidden">
        @foreach ($toko as $t)
            @php [$label, $warna] = $status($t); @endphp
            <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-800">{{ $t->nama_toko }}</p>
                        <p class="truncate text-xs text-slate-400">{{ $t->owner_email }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium {{ $warna }}">{{ $label }}</span>
                </div>
                <p class="mt-2 text-sm text-slate-600">{{ config("paket.daftar.{$t->paket}.nama", $t->paket) }} · s/d {{ $t->aktif_sampai?->translatedFormat('d M Y') ?? '-' }}</p>
                <p class="text-xs text-slate-400">{{ $t->users_count }} user · {{ $t->orders_count }} order</p>
                <button type="button" onclick='bukaPerpanjang({{ json_encode(['id' => $t->id, 'nama' => $t->nama_toko, 'paket' => $t->paket]) }})'
                    class="mt-3 flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary/10 text-sm font-semibold text-primary">
                    <i class="fa-solid fa-calendar-plus"></i> Perpanjang manual
                </button>
            </div>
        @endforeach
    </div>

    <div class="mt-4 hidden overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100 md:block">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Toko</th>
                    <th class="px-4 py-3">Paket</th>
                    <th class="px-4 py-3">Aktif sampai</th>
                    <th class="px-4 py-3 text-right">User</th>
                    <th class="px-4 py-3 text-right">Order</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($toko as $t)
                    @php [$label, $warna] = $status($t); @endphp
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800">{{ $t->nama_toko }}</p>
                            <p class="text-xs text-slate-400">{{ $t->owner_email }} · {{ $t->no_hp }}</p>
                        </td>
                        <td class="px-4 py-3">{{ config("paket.daftar.{$t->paket}.nama", $t->paket) }}</td>
                        <td class="px-4 py-3">
                            {{ $t->aktif_sampai?->translatedFormat('d M Y') ?? '-' }}
                            <span class="ml-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $warna }}">{{ $label }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">{{ $t->users_count }}</td>
                        <td class="px-4 py-3 text-right">{{ $t->orders_count }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" onclick='bukaPerpanjang({{ json_encode(['id' => $t->id, 'nama' => $t->nama_toko, 'paket' => $t->paket]) }})'
                                class="h-10 rounded-xl px-3 text-sm font-semibold text-primary hover:bg-primary/10">Perpanjang</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada toko yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $toko->links() }}</div>

    {{-- MODAL PERPANJANG --}}
    <div id="modalPerpanjang" class="modal-overlay hidden opacity-0 fixed inset-0 z-50 bg-black/40 p-4 transition-opacity duration-300">
        <form method="POST" id="formPerpanjang" class="modal-content w-full max-w-md scale-95 -translate-y-6 rounded-2xl bg-white p-6 shadow-2xl transition-all duration-300">
            @csrf
            <h3 class="text-lg font-bold text-slate-800">Perpanjang manual</h3>
            <p class="text-sm text-slate-500" id="namaToko"></p>
            <label class="mt-4 block text-sm font-medium text-slate-700">Paket</label>
            <select name="paket" class="mt-1 h-11 w-full rounded-xl border-slate-200 text-base md:text-sm">
                @foreach (config('paket.daftar') as $kode => $p)
                    <option value="{{ $kode }}">{{ $p['nama'] }} · Rp {{ number_format($p['harga'], 0, ',', '.') }}/bln</option>
                @endforeach
            </select>
            <label class="mt-3 block text-sm font-medium text-slate-700">Bulan</label>
            <input type="number" name="bulan" value="1" min="1" max="24" class="mt-1 h-11 w-full rounded-xl border-slate-200 text-base md:text-sm">
            <label class="mt-3 block text-sm font-medium text-slate-700">Keterangan</label>
            <input name="keterangan" placeholder="mis. Transfer BCA 5 Des" class="mt-1 h-11 w-full rounded-xl border-slate-200 text-base md:text-sm">
            <div class="mt-5 flex gap-2">
                <button type="button" onclick="closeModal('modalPerpanjang')" class="h-11 flex-1 rounded-xl border border-slate-200 text-sm font-medium text-slate-600">Batal</button>
                <button class="h-11 flex-1 rounded-xl bg-primary text-sm font-semibold text-white hover:bg-primary_hover">Simpan</button>
            </div>
        </form>
    </div>
@endsection

@push('addon-script')
    <script>
        function bukaPerpanjang(t) {
            const form = document.getElementById('formPerpanjang');
            form.action = @json(url('admin/toko')) + '/' + t.id + '/perpanjang';
            form.paket.value = t.paket;
            document.getElementById('namaToko').textContent = t.nama;
            showModal('modalPerpanjang');
        }
    </script>
@endpush
