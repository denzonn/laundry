# CLAUDE.md

Sistem Manajemen Laundry **SaaS multi-toko** (banyak laundry berlangganan bulanan), dibangun di atas base project Laravel milik user.
**Web = owner (back office: dashboard ringkas, laporan, master, user, pengeluaran, stok bahan, pengaturan, langganan) & superadmin (pemilik platform). Semua yang ada di aplikasi Android TIDAK dibuat di web** (tidak dobel): order (buat, daftar, detail, bayar, status, batal), pelanggan, antar-jemput, tugas kurir, cetak struk. Kasir & kurir hanya lewat aplikasi (repo Flutter terpisah, API di [routes/api.php](routes/api.php)); owner juga memakai aplikasi untuk aksi order (mis. batal).
Roadmap & detail ada di [docs/](docs/), baca [docs/roadmap.md](docs/roadmap.md) dulu sebelum mengerjakan fitur.

## Stack

- **Backend**: Laravel 12, PHP 8.2+, MySQL (Laragon). DB: `DB_DATABASE` di `.env`.
- **Frontend**: Blade + Tailwind CSS 3 (via PostCSS) + Vite, jQuery 3, SweetAlert2, Select2, Flatpickr, Font Awesome 6 (CDN).
- **Test**: Pest 4 (`php artisan test` / `./vendor/bin/pest`).
- **Format**: Laravel Pint (`./vendor/bin/pint`).

## Perintah

```bash
composer dev            # serve + queue + pail + vite sekaligus
npm run dev             # vite saja
npm run build           # build aset produksi
php artisan migrate --seed
php artisan test
./vendor/bin/pint
```

## Pola Base Project (WAJIB diikuti)

Halaman CRUD memakai pola **Blade shell + AJAX JSON**:

1. Route `GET /xxx` → return view (layout `layouts.app`, section `title`, `page_title`, `page_description`, `content`, push `addon-script`).
2. Route `GET /xxx/data` → return JSON paginate (`->paginate()`), dirender di JS.
3. Store/update/delete → JSON `{ message }`, error validasi 422 bawaan Laravel.

Helper JS global (di [resources/js/](resources/js/), dipakai, jangan dibuat ulang):

| Helper | Kegunaan |
|---|---|
| `ajaxRequest({url,type,data,before,success,error,complete})` | wrapper `$.ajax`, error default SweetAlert |
| `renderPagination(res, 'loadData', '#pagination')` | pagination dari response paginate |
| `renderInfo(selector, res)` | info "menampilkan x dari y" |
| `loadingSkeleton(selector, rows, skeleton.table)` | skeleton loading |
| `emptyTable(colspan, title, subtitle)` / `tableError(colspan)` | state kosong / gagal |
| `debounceSearch(selector, cb)` / `refreshData(btn, search, cb)` | search & refresh |
| `hapusData({url,name,reload})` | konfirmasi + delete |
| `initSelect2()` / `initDateRangePicker(...)` | select & date range |
| `showModal(id)` / `closeModal(id)` | modal (`.modal-overlay` > `.modal-content`) |
| `showToast(msg, type)` | toast |
| `esc(str)` | escape HTML, **wajib** untuk data user yang dirender lewat template string |
| `formatHp('62812...')` | tampil `0812-xxxx-xxx` |
| `badgeOrder(status)` | badge status order / status bayar; warna & label dari `Order::WARNA` / `Order::LABEL` (global `window.WARNA_ORDER`) |
| `formError(xhr, form)` | error handler form AJAX: tutup loading, 422 → isi `<p class="err" data-for="field">` |
| `formatRupiah`, `toNumber`, `getNominal`, `formatTanggal`, `formatTanggalIndo`, `formatTanggalJam`, `formatBadgeStatus` | format |
| `App.loading.show()` / `App.submitLoading()` | loading overlay (di `includes/script.blade.php`) |

Komponen Blade `<x-input>`, `<x-select>` di [resources/views/components/](resources/views/components/) masih **kosong**, jangan dipakai sebelum diisi.
CSRF untuk semua `$.ajax` sudah di-set global (`$.ajaxSetup` di `includes/script.blade.php`).
`App.submitLoading()` aktif global di layout: setiap `submit` form memunculkan loading, jadi form AJAX wajib memanggil `App.loading.hide()` di **awal** `success`/`error` (bukan di `complete`, karena `hide()` = `Swal.close()` yang akan menutup alert error).
Script `@push('addon-script')` dijalankan layout **setelah** bundle Vite (module) siap (ditahan di `<template id="pageScripts">`), jadi helper global boleh dipanggil langsung di top-level script halaman; tetap script klasik (function global untuk `onclick`). Isi push hanya `<script>` inline, tanpa `src`.
Modal (`.modal-overlay > .modal-content`) otomatis tampil sebagai **bottom sheet** di HP (CSS di app.css), tidak perlu kelas tambahan.
Flash session `success|error|warning|info` otomatis jadi toast SweetAlert.

Warna tema di [tailwind.config.js](tailwind.config.js): **satu warna merek saja, ocean navy** `primary` `#0F4C81` (+`primary_hover`, `primary_dark` untuk sidebar/hero; tint pakai `primary/5`, `primary/10`, `sky-*`). `secondary` hanya navy terang `#1E6FB5`; **jangan campur warna aksen lain (mint/hijau) sebagai warna merek**. Di atas panel navy, tombol utama = putih teks `text-primary`. Hijau hanya semantik (lunas/selesai/WhatsApp), merah hanya error/hapus/terlambat/pengeluaran. Font `font-poppins`. Ganti warna → ikut ubah `theme-color` (pwa, manifest, offline.html), ikon `public/icons/`, CSS Select2 di app.css.
Kelas Tailwind yang dibentuk dinamis di JS → tambahkan ke `safelist`.

## Aturan UI: Mobile & Tablet First

Target web: owner di **HP, tablet & desktop** (kasir memakai aplikasi Android). Detail di [docs/ui-guidelines.md](docs/ui-guidelines.md).

- Tulis kelas mobile dulu, lalu `md:` (tablet) dan `lg:` (desktop).
- Tabel di mobile → tampil sebagai **card list** (`md:hidden` card, `hidden md:table` tabel).
- Tombol/target sentuh minimal 44px (`h-11`). Input `text-base` di mobile (cegah zoom iOS).
- Menu utama owner mudah dijangkau jempol lewat bottom nav di HP.

### Tampilan Tiap Halaman Harus Unik

Jangan copy-paste satu template CRUD "judul + tombol + tabel" ke semua halaman. Setiap halaman dirancang sesuai isi & tugasnya:
- Pilih layout yang paling cocok dengan datanya: grid kartu (user, layanan), list/timeline (order, riwayat status), form + preview langsung (pengaturan struk), kanban per status (antrian order), ringkasan angka + grafik (dashboard/laporan).
- Beri tiap halaman identitas visual sendiri: header/hero kecil dengan ikon & aksen warna khas modul, ilustrasi state kosong yang relevan (bukan ikon folder generik), komposisi berbeda.
- Tetap konsisten di **dasar**: warna tema, font, radius (`rounded-2xl`), ukuran tombol, badge status, helper JS. Unik di komposisi, bukan di sistem desain.
- Sebelum membuat halaman baru, cek halaman yang sudah ada supaya tidak mengulang layout yang sama.

## Konvensi

- Logika status & uang order ada di model [Order.php](app/Models/Order.php) (`ubahStatus`, `bayar`, `statusBerikutnya`, `kodeBaru`). Controller hanya validasi + transaksi DB + `lockForUpdate`. Jangan duplikasi aturan ini di JS selain untuk tampilan.
- Pesan WhatsApp dibangun di PHP satu tempat: `Order::pesanWa('masuk'|'selesai'|'tagihan')` / `Order::waUrl(...)` (template dari `Pengaturan::toko()`, `tagihan` dari `Order::TEMPLATE_TAGIHAN`). Jangan merakit pesan WA di JS.
- Kriteria order terlambat & piutang ada di scope `Order::terlambat()` / `Order::piutang()`; label status bayar di `Order::LABEL_BAYAR`. Pakai ini, jangan tulis ulang kondisinya.
- Dashboard & laporan (read-only) dirender server-side di Blade, filter lewat query string `?start=&end=` (partial [laporan/_periode](resources/views/laporan/_periode.blade.php)), bukan pola AJAX JSON. Query agregat di controller, hanya fungsi SQL yang jalan di MySQL & SQLite (`DATE()`, bukan `DATE_FORMAT`).
- Cetak: layout sudah menyembunyikan sidebar/header/footer/bottom nav saat print; di halaman pakai `print:hidden` untuk tombol dan `hidden print:block` untuk judul cetak.
- Halaman publik lacak `/lacak/{slug-toko}/{kode}` (kode order hanya unik per toko) tidak memakai `layouts.app`; kode order bisa ditebak, jadi jangan tampilkan no HP/alamat/item, nama pelanggan disamarkan.
- Hapus master yang dipakai order → FK `restrictOnDelete` → handler di [bootstrap/app.php](bootstrap/app.php) membalas 422 dengan pesan jelas.
- Bottom nav HP ada di layout; elemen `fixed bottom-*` di halaman harus di atas `bottom-16` di HP/tablet, atau sembunyikan nav dengan `@section('no_bottom_nav', true)`. Bottom nav owner: Beranda · Laporan · Pengeluaran · Langganan · Menu (`data-open-sidebar`), elemen ke-4 = pola `routeIs` untuk status aktif. Halaman form panjang dengan bar Simpan fixed → sembunyikan nav (contoh: pengaturan). Header tinggi `h-16` HP / `lg:h-[72px]` → sticky di halaman pakai `top-16 lg:top-[72px]`.
- Layout `<main>` memakai `overflow-x-clip` (bukan `hidden`) agar `sticky` di dalam halaman tetap jalan.
- Upload file lewat AJAX: `ajaxRequest` tidak mendukung `FormData`, pakai `$.ajax({ type: 'POST', data: new FormData(form), processData: false, contentType: false })` langsung; update kirim `_method=PUT` di FormData (PHP tidak mem-parse multipart untuk PUT). Contoh: [pengeluaran/index](resources/views/pengeluaran/index.blade.php).
- Data kecil (layanan, parfum, metode, bahan) → endpoint `data` tanpa pagination; data besar (pelanggan, order) → `paginate()`.
- Stok bahan hanya diubah lewat `Bahan::mutasi('masuk'|'keluar'|'penyesuaian', jumlah, user, ket)` (transaksi + lock, tercatat di `mutasi_bahan`). Jangan `update(['stok' => ...])` langsung.
- **Tidak ada WA otomatis** (Fonnte sudah dihapus): WhatsApp hanya lewat tombol `wa.me` manual dari `Order::waUrl()`. Jangan menambah pengiriman WA otomatis / API WA pihak ketiga tanpa diminta.
- **PWA**: [manifest](public/manifest.webmanifest), [sw.js](public/sw.js), [offline.html](public/offline.html), ikon `public/icons/` (dipasang lewat partial `includes/pwa` di layout app, auth, dan lacak). Aturan cache SW: halaman HTML selalu dari jaringan dan **tidak disimpan** (data privat) → offline tampil `offline.html`; cache-first hanya untuk `/build/` (nama ber-hash) & `/icons/`; POST/AJAX/JSON tidak disentuh. Ubah aset precache → naikkan versi `CACHE` di sw.js. Halaman publik **`/download`** ([download.blade.php](resources/views/download.blade.php)) = "download aplikasi": tombol install (`beforeinstallprompt`, Chrome/Edge), panduan iPhone (Safari → Tambah ke Layar Utama), panduan manual, QR di desktop. Tombol install hanya muncul di **HTTPS** atau localhost.

- **API Android** ([routes/api.php](routes/api.php), [docs/api.md](docs/api.md)): prefix `/api/v1`, token Sanctum (`Api\AuthController`). Memakai **controller yang sama** dengan web; method yang mengembalikan halaman pakai `$this->tampil('view', $data)` / `$this->sukses('pesan')` (base [Controller](app/Http/Controllers/Controller.php)) agar `/api/*` otomatis dapat JSON. Jangan buat controller API terpisah yang menduplikasi query. Route web baru yang relevan untuk app → tambahkan juga di api.php dengan role middleware yang sama.
  **Setiap perubahan yang memengaruhi app** (bentuk response, endpoint, kode error, aturan role/paket) → perbarui [docs/api.md](docs/api.md) **dan** tambahkan checklist di atas [docs/mobile/PERUBAHAN.md](docs/mobile/PERUBAHAN.md) (dibaca developer Flutter; [docs/mobile/CLAUDE.md](docs/mobile/CLAUDE.md) = CLAUDE.md repo Flutter).

- Bahasa domain & UI: **Bahasa Indonesia** (nama tabel/kolom boleh Indonesia, konsisten dengan [docs/database.md](docs/database.md)).
- Uang disimpan `unsignedBigInteger` (Rupiah bulat), berat `decimal(8,2)` kg.
- Validasi pakai Form Request bila rules > 3 field; selain itu `$request->validate()` di controller.
- Satu controller per modul, tanpa repository/service layer kecuali logika dipakai >1 tempat (mis. hitung total order).
- Otorisasi role via middleware `role:...`. Role toko: `User::ROLE` = owner, kasir, kurir; plus `superadmin` (pemilik platform, `toko_id` null, hanya `/admin/*` & profil, tidak bisa login API).
- **Web**: route toko di grup `['role:owner', 'langganan']`; kasir/kurir ditolak saat login web (`LoginRequest`). **API**: grup `['role:owner,kasir', 'langganan']` & `['role:owner', 'langganan']`; kurir hanya `tugas` + `PATCH pengiriman/{id}/status` (tugas miliknya → 403). Route baru wajib masuk grup yang sesuai (jangan di `auth` saja).
- **Multi-toko (WAJIB)**: tenant = baris `pengaturan` (model `Pengaturan`), toko aktif di `Pengaturan::$aktif` (`pakai()`, `toko()`, `idAktif()`), di-set [SetTokoAktif](app/Http/Middleware/SetTokoAktif.php) dari user login (sebelum route model binding). Setiap tabel data punya `toko_id` + trait [MilikToko](app/Models/Concerns/MilikToko.php) (global scope **fail-closed**: tanpa toko aktif hasil kosong; `toko_id` terisi otomatis). Tabel data baru → kolom `toko_id` + `use MilikToko`. Aturan validasi `exists`/`unique` **tidak** lewat scope → selalu tambah `->where('toko_id', Pengaturan::idAktif())`. Unique DB = komposit `(toko_id, kolom)`. Query lintas toko (superadmin, job, webhook) pakai `withoutGlobalScope('toko')`; job set `Pengaturan::pakai($order->toko)`. `User` di-scope hanya bila toko aktif ada (login terjadi sebelum toko diketahui), `toko_id` user tidak fillable.
- **Langganan & paket**: [config/paket.php](config/paket.php) (harga, `maks_user`, `fitur`, trial). Middleware `langganan` (habis → web redirect `/langganan`, API 402) dan `langganan:fitur` (di luar paket → redirect / 403). Fitur: `antar_jemput`, `stok_bahan`, `laba_rugi`. Batas user di `UserController::store` (`bisaTambahUser`). Masa aktif hanya diubah lewat `Pengaturan::perpanjang(paket, bulan)` (dari sisa masa aktif). Toko baru lewat `Pengaturan::daftar()` (halaman `/daftar`, trial + data awal `isiDataAwal()`).
- **Midtrans QRIS** ([TagihanLangganan](app/Models/TagihanLangganan.php)): `buat()` → Core API charge QRIS; lunas **hanya** lewat `proses()` dari webhook `POST /api/midtrans/notifikasi` (cek `signatureValid`) atau polling status ke Midtrans (`cekMidtrans`, untuk lokal tanpa webhook). `proses()` idempoten (lock, hanya `pending`) & cek nominal. `.env`: `MIDTRANS_SERVER_KEY`, `MIDTRANS_IS_PRODUCTION`, `MIDTRANS_QRIS_ACQUIRER`. Test pakai `Http::fake()`.
- Aturan status antar-jemput di `Pengiriman::ubahStatus` (`Pengiriman::ALUR`, kurir tidak bisa `batal`). Ongkos yang ditagih tetap `orders.biaya_antar`; `pengiriman.biaya` hanya info.
- **Poin member**: saldo hanya diubah lewat `Pelanggan::mutasiPoin(jenis, ±poin, order, ket)` (lock + `riwayat_poin`). Dapat poin di `Order::ubahStatus` → `beriPoin()` saat `diambil`, refund saat `batal`; tukar poin dihitung & divalidasi di `OrderController::store` (`potongan_poin`). Konfigurasi di `Pengaturan::toko()` (`poin_aktif`, `rupiah_per_poin`, `nilai_poin`).
- Blade `@json([...])` dengan array berisi koma **rusak** (Blade memecah argumen di koma). Untuk data ke `onclick`, pakai `{{ json_encode([...]) }}` (contoh: `bukaPerpanjang` di [admin/toko](resources/views/admin/toko.blade.php)).
- Setiap fitur yang ada logika uang/status wajib ada minimal 1 Pest feature test.

## Menu Sidebar

Menu didefinisikan sebagai array di [sidebar.blade.php](resources/views/includes/sidebar.blade.php): `[nama_route, label, ikon, roles?]`.
Item hanya tampil bila route-nya sudah terdaftar (`Route::has`), jadi cukup buat route dengan nama yang sama.
Elemen ke-4 = daftar role yang boleh melihat (mis. `$o` = `['owner']`, `['superadmin']`); tanpa elemen ke-4 = owner. Elemen ke-5 = fitur paket (menu tetap tampil dengan ikon gembok bila tidak termasuk paket). Bottom nav ([bottom-nav](resources/views/includes/bottom-nav.blade.php)) hanya untuk owner; halaman superadmin pakai `no_bottom_nav`.

## Testing

`phpunit.xml` memakai sqlite `:memory:`, jadi aman dari DB MySQL. Jangan dihapus, karena `RefreshDatabase` menghapus isi database.
Setiap Feature test otomatis punya toko aktif `$this->toko` (paket Bisnis, [tests/Pest.php](tests/Pest.php)); toko lain: `buatToko([...])`. Setelah request API, panggil `logoutSemua()` sebelum login web. Request login asli berjalan tanpa toko aktif → di test panggil `Pengaturan::pakai(null)` dulu.
Login seeder (toko "Laundry Demo"): `owner@laundry.test` (owner, web), `kasir@laundry.test` (kasir, aplikasi), `kurir@laundry.test` (kurir, aplikasi), `admin@laundry.test` (superadmin, web `/admin/toko`), semua password `password`.
