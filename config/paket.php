<?php

/*
| Paket langganan bulanan (SaaS). Ubah harga/batas di sini saja.
| maks_user: owner + kasir + kurir (null = tanpa batas).
| fitur: modul yang terbuka; modul di luar daftar dikunci (route middleware `fitur:xxx`).
*/

return [
    'trial_hari' => 7,
    'trial_paket' => 'pro', // toko baru mencoba semua fitur Pro dulu

    'bulan' => [1, 3, 6, 12], // pilihan lama perpanjangan

    'daftar' => [
        'basic' => [
            'nama' => 'Basic',
            'harga' => 20000,
            'maks_user' => 2,
            'fitur' => [],
            'keterangan' => 'Kasir, order, pelanggan, struk, laporan pendapatan & piutang',
        ],
        'pro' => [
            'nama' => 'Pro',
            'harga' => 45000,
            'maks_user' => 6,
            'fitur' => ['antar_jemput', 'stok_bahan', 'laba_rugi'],
            'keterangan' => 'Semua di Basic + antar-jemput & kurir, stok bahan, laba rugi',
        ],
        'bisnis' => [
            'nama' => 'Bisnis',
            'harga' => 75000,
            'maks_user' => null,
            'fitur' => ['antar_jemput', 'stok_bahan', 'laba_rugi'],
            'keterangan' => 'Semua di Pro + user tanpa batas',
        ],
    ],

    'fitur' => [
        'antar_jemput' => 'Antar-jemput & kurir',
        'stok_bahan' => 'Stok bahan',
        'laba_rugi' => 'Laporan laba rugi',
    ],
];
