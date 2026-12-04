{{-- Navigasi bawah khusus HP/tablet (lg ke atas pakai sidebar). Sembunyikan per halaman dengan @section('no_bottom_nav', true). --}}
@php
    // hanya owner (superadmin tanpa bottom nav); order dibuat di aplikasi Android, jadi tanpa FAB "Baru"
    $nav = [
        ['dashboard', 'Beranda', 'fa-house'],
        ['laporan.pendapatan', 'Laporan', 'fa-chart-line', 'laporan.*'],
        ['pengeluaran', 'Pengeluaran', 'fa-money-bill-wave'],
        ['langganan', 'Langganan', 'fa-crown'],
        [null, 'Menu', 'fa-grip'],
    ];
@endphp

<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/80 bg-white/95 shadow-[0_-8px_24px_-12px_rgba(15,76,129,0.18)] backdrop-blur lg:hidden print:hidden"
    style="padding-bottom: env(safe-area-inset-bottom)">
    <div class="mx-auto grid h-16 max-w-xl grid-cols-5">
        @foreach ($nav as $item)
            @php [$route, $label, $icon] = $item; @endphp
            @if ($route === null)
                <button type="button" data-open-sidebar class="flex flex-col items-center justify-center gap-1 text-[11px] font-medium text-slate-400 active:text-primary">
                    <i class="fa-solid {{ $icon }} text-lg"></i>{{ $label }}
                </button>
            @else
                @php $aktif = request()->routeIs($item[3] ?? $route); @endphp
                <a href="{{ route($route) }}"
                    class="relative flex flex-col items-center justify-center gap-1 text-[11px] font-medium {{ $aktif ? 'text-primary' : 'text-slate-400 active:text-primary' }}">
                    @if ($aktif)
                        <span class="absolute top-0 h-1 w-8 rounded-b-full bg-primary"></span>
                    @endif
                    <i class="fa-solid {{ $icon }} text-lg"></i>{{ $label }}
                </a>
            @endif
        @endforeach
    </div>
</nav>
