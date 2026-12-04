# Roadmap Sistem Manajemen Laundry

Status: `[ ]` belum · `[~]` dikerjakan · `[x]` selesai

Urutan fase = urutan kerja. Tiap fase harus bisa dipakai (shippable) sebelum lanjut.
Referensi: [database.md](database.md) · [alur-bisnis.md](alur-bisnis.md) · [ui-guidelines.md](ui-guidelines.md)

---

## Fase 0 — Bersih-bersih Base Project

Tujuan: login → dashboard kosong jalan tanpa error.

- [x] Hapus route Breeze yang controllernya tidak ada di `routes/auth.php` (sisakan login & logout)
- [x] Hapus test Breeze yang tidak relevan (`tests/Feature/Auth/*` kecuali Authentication, `ProfileTest`)
- [x] Buat route + view `dashboard` (placeholder)
- [x] Ganti sidebar HRIS → menu laundry (lihat struktur menu di bawah)
- [x] Navbar: nama & role dari `auth()->user()`, hapus notifikasi hardcode
- [x] Footer & logo: "Base Project / HRIS" → nama laundry (dari `config('app.name')`)
- [x] Hapus double load jQuery
- [x] `.env`: `APP_NAME`, `APP_LOCALE=id`, `APP_FAKER_LOCALE=id_ID`, `DB_DATABASE=laundry`
- [x] `phpunit.xml` pakai sqlite `:memory:` (sebelumnya test akan menghapus DB MySQL)
- [x] Login view memakai `layouts.auth` yang tidak ada → `landing.blade.php` di-rename jadi `auth.blade.php`

**Selesai bila**: login sukses → dashboard, `php artisan test` hijau.

## Fase 1 — Auth, Role & Pengaturan Toko

- [x] Migration: tambah `role` (`owner`, `kasir`), `no_hp`, `foto`, `aktif` di `users`
- [x] Middleware `role` (`role:owner`)
- [x] Seeder: 1 owner, 1 kasir
- [x] CRUD User/Karyawan (owner only)
- [x] Halaman Pengaturan Toko: nama, alamat, no HP/WA, logo, footer struk, ukuran kertas struk (58/80mm)
- [x] Ganti password & profil sendiri (+ foto)
- [x] Login ditolak bila akun nonaktif; menonaktifkan user memutus sesinya
- [x] Owner tidak bisa hapus/nonaktifkan/menurunkan role dirinya sendiri
- [x] Menu sidebar khusus owner disembunyikan dari kasir

**Selesai bila**: kasir tidak bisa akses menu owner (ada test).

## Fase 2 — Master Data

- [x] **Layanan**: nama, kategori (kiloan/satuan), satuan (kg/pcs/m²), harga, estimasi durasi (jam), aktif
- [x] **Pelanggan**: nama, no HP (unik), alamat, catatan; cari cepat by nama/HP
- [x] **Parfum** (opsional, daftar pilihan saat order)
- [x] **Metode Pembayaran**: Tunai, Transfer, QRIS (seeder, bisa ditambah), minimal 1 aktif
- [x] No HP pelanggan dinormalisasi ke format `62xxx` (siap wa.me, unik konsisten)
- [x] Seeder contoh layanan & parfum (`MasterSeeder`)

**Selesai bila**: semua master bisa CRUD di HP tanpa scroll horizontal.

## Fase 3 — Transaksi Order (INTI)

- [x] Halaman **Order Baru** (mobile-first, 1 layar):
  - pilih/cari pelanggan, atau tambah cepat (nama + HP) inline
  - tambah item layanan → qty/berat → subtotal otomatis
  - diskon (nominal), biaya antar/jemput (opsional), catatan, parfum
  - estimasi selesai otomatis dari layanan terlama (bisa diubah)
  - pembayaran: Bayar Nanti / DP / Lunas
- [x] Generate kode invoice `LND-YYMMDD-XXXX`
- [x] Hitung total di server (jangan percaya total dari client)
- [x] **Daftar Order**: filter status, status bayar, tanggal; cari kode/nama/HP
- [x] **Detail Order**: item, riwayat status, riwayat pembayaran
- [x] Update status sesuai alur (lihat [alur-bisnis.md](alur-bisnis.md)), tercatat di `order_status_logs`
- [x] Tambah pembayaran (pelunasan) → status bayar otomatis
- [x] Batalkan order (owner only, wajib alasan)
- [x] Test: hitung total, DP/pelunasan, transisi status ilegal ditolak
- [x] Cegah hapus layanan/pelanggan/parfum/metode yang sudah dipakai order (FK `restrictOnDelete` → pesan "nonaktifkan saja")
- [x] Detail pelanggan: tampilkan riwayat order (5 terakhir + jumlah & total belanja)
- [x] Bottom nav HP: Beranda · Order · + Baru · Pelanggan (`@section('no_bottom_nav', true)` untuk menyembunyikan)
- [ ] Edit order setelah dibuat (ubah item/harga, owner only), belum dibuat, tunggu kebutuhan

**Selesai bila**: satu order bisa dibuat → diproses → diambil → lunas, dari HP.

## Fase 4 — Struk & Notifikasi WhatsApp

- [x] Halaman cetak struk (CSS `@media print`, lebar 58/80mm), tombol Print (`order/{order}/struk`, `?print=1` auto print)
- [x] Tombol "Kirim WA" → link `https://wa.me/62xxx?text=...` (nota + link lacak). Tanpa API berbayar dulu
- [x] Template pesan WA di pengaturan (order masuk, order selesai)
- [x] Halaman publik **Lacak Order** `/lacak/{kode}` (tanpa login, tampil status & total saja)
- [x] Banner "Cetak Struk / Kirim WA" di Detail Order setelah order dibuat (`?baru=1`)
- [x] Tombol WA cepat di tiket Daftar Order berstatus Siap Diambil
- [x] Form `/lacak` cari kode, nama pelanggan disamarkan (`Bu***`), throttle 30/menit

**Selesai bila**: kasir bisa cetak struk & kirim WA dalam 2 tap.

## Fase 5 — Dashboard & Laporan

- [x] Dashboard: order hari ini, pendapatan hari ini, order per status (antrian), order jatuh tempo/terlambat
  - antrian per status → link `order?status=xxx` (Daftar Order membaca `?status=`), daftar siap diambil + tombol WA
  - uang (pendapatan hari ini, piutang, grafik 7 hari CSS) hanya untuk owner; kasir melihat jumlah & antrian saja
- [x] Laporan Pendapatan (periode, per metode bayar, per hari) — basis kas: Σ `pembayaran.jumlah`
- [x] Laporan Order (periode, per layanan, per status) — omzet & per layanan tanpa order batal, jumlah batal tetap tampil
- [x] Laporan Piutang (order belum lunas, terlama di atas, umur tagihan, tombol WA pengingat)
- [~] Export Excel/PDF: baru print-friendly (`print:` Tailwind + tombol Cetak). Library export belum dipasang, tunggu kebutuhan

## Fase 6 — Pengeluaran & Laba Sederhana

- [x] Kategori pengeluaran (deterjen, listrik, gaji, dll) — default di `KategoriPengeluaranSeeder`, dikelola dari halaman Pengeluaran; kategori terpakai tidak bisa dihapus (422)
- [x] Input pengeluaran harian (+ foto nota opsional, image ≤ 2 MB di disk `public/nota`) — owner saja; input oleh kasir belum (tunggu kebutuhan)
- [x] Laporan Laba Rugi sederhana: pendapatan − pengeluaran per periode — basis kas (Σ `pembayaran.jumlah` − Σ `pengeluaran.jumlah`), rincian per kategori, arus per hari (≤ 62 hari) / per bulan

## Fase 7 — Lanjutan (dikerjakan bila dibutuhkan)

- [ ] Multi cabang/outlet (`outlet_id` di order, user, pengeluaran) — menunggu keputusan owner
- [x] Antar-jemput & kurir — role `kurir` (login hanya ke **Tugas Saya** `tugas` & Profil), tabel `pengiriman` (jemput/antar, jadwal, kurir, status `dijadwalkan → dalam_perjalanan → selesai` / `batal`). Jadwal dibuat di Detail Order bagian "Antar / Jemput"; papan **Antar Jemput** (`pengiriman`, owner+kasir) per tanggal/status/kurir untuk tugaskan ulang. Kurir hanya melihat sisa tagihan, pembayaran tetap dicatat kasir
- [x] Member / poin — default **mati**, aktifkan di Pengaturan Toko → "Member & Poin" (default 1 poin per Rp10.000, 1 poin = Rp100). Poin didapat saat order `diambil`, ditukar di Order Baru, dikembalikan bila order batal; jejak di `riwayat_poin`. **Paket deposit/saldo belum**
- [x] Inventori bahan (stok deterjen, parfum, plastik) — halaman **Stok Bahan** (`bahan`, owner, grup Gudang): tabung stok vs minimum, Masuk / Pakai / Stok opname via `Bahan::mutasi()`, riwayat 30 terakhir, banner stok menipis di dashboard owner. Default di `Bahan::DEFAULT` (dipasang `Pengaturan::isiDataAwal()`). Belum terhubung otomatis ke order (pemakaian dicatat manual)
- [~] WhatsApp API otomatis (Fonnte) — **dihapus** (tidak dipakai di SaaS); WA hanya tombol wa.me manual
- [x] PWA (install di HP, ikon home screen) — `public/manifest.webmanifest`, `public/sw.js`, `public/offline.html`, ikon di `public/icons/`

## Fase 8 — SaaS Multi-toko & Aplikasi Android

- [x] API v1 untuk aplikasi Android (Sanctum), kontrak di `docs/api.md`, CLAUDE.md Flutter di `docs/mobile/CLAUDE.md`
- [x] Multi-toko: `pengaturan` = toko (tenant), `toko_id` + global scope fail-closed di semua tabel data, unique per toko, lacak `/lacak/{slug}/{kode}`
- [x] Web hanya owner & superadmin; kasir & kurir hanya aplikasi Android (login web ditolak)
- [x] Halaman operasional dihapus dari web (order, pelanggan, antar-jemput, struk) — hanya di aplikasi; dashboard & piutang web jadi ringkasan read-only
- [x] Pendaftaran toko `/daftar` (trial 7 hari paket Pro + data awal)
- [x] Paket bulanan Basic Rp20rb / Pro Rp45rb / Bisnis Rp75rb (`config/paket.php`): batas user & fitur (antar-jemput, stok bahan, laba rugi); langganan habis → web diarahkan ke Langganan, API 402
- [x] Bayar langganan QRIS Midtrans (Core API) + webhook bersignature, perpanjang dari sisa masa aktif
- [x] Superadmin `/admin/toko`: daftar toko, perpanjang manual (tunai/transfer)
- [ ] Laporan web lebih lengkap: export Excel/PDF, banding periode lalu, per kasir, pelanggan teratas, jam sibuk
- [ ] Email pengingat langganan H-3 & lupa password

---

## Struktur Menu Sidebar

| Grup | Menu | Role |
|---|---|---|
| — | Dashboard | owner, kasir (kurir dialihkan ke Tugas Saya) |
| — | Tugas Saya, Profil | kurir |
| Transaksi | Order Baru, Daftar Order, Antar Jemput | owner, kasir |
| Master | Pelanggan | owner, kasir |
| Master | Layanan, Parfum, Metode Bayar | owner |
| Keuangan | Pengeluaran | owner (kasir input saja: opsional) |
| Gudang | Stok Bahan | owner |
| Laporan | Pendapatan, Order, Piutang, Laba Rugi | owner |
| Pengaturan | Toko, User | owner |

Mobile: bottom nav 4 item → **Beranda · Order · + Baru · Pelanggan**, sisanya di sidebar (hamburger). Kurir: **Tugas · Profil**.
