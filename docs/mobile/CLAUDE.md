# CLAUDE.md

Aplikasi Android **Sistem Manajemen Laundry** (Flutter), client dari backend Laravel di repo terpisah (`Laundry`, web + API).
Backend adalah **SaaS multi-toko**: banyak laundry berlangganan. Aplikasi ini untuk **kasir & kurir**, dan owner untuk semua aksi order (termasuk **batal order**, hanya owner). **Order, pelanggan, antar-jemput & struk HANYA ada di aplikasi** (web tidak punya halaman ini lagi); web hanya untuk owner: laporan, master, pengeluaran, stok, pengaturan, bayar langganan.
Kontrak API lengkap ada di [docs/api.md](docs/api.md) (salinan dari repo backend, `docs/api.md`). **Baca dulu sebelum membuat fitur.** Kalau API berubah di backend, salin ulang file itu.
Perubahan backend yang harus disesuaikan di app ada di [docs/PERUBAHAN.md](docs/PERUBAHAN.md) (salinan `docs/mobile/PERUBAHAN.md` backend): **cek checklist-nya setiap kali file itu diperbarui**, kerjakan yang belum.

## Stack

- **Flutter** (stable terbaru), Dart 3, target Android (iOS menyusul, jangan pakai API khusus Android tanpa alasan).
- State: `flutter_riverpod`. Routing: `go_router`. HTTP: `dio`.
- Token: `flutter_secure_storage` (**jangan** `shared_preferences` untuk token).
- Format: `intl` (locale `id_ID`). Font: `google_fonts` (Poppins).
- Fitur perangkat: `url_launcher` (WA, telepon, Maps), `print_bluetooth_thermal` + `esc_pos_utils_plus` (struk), `image_picker` (foto bukti/profil), `mobile_scanner` (scan kode order), `fl_chart` (grafik laporan).
- Jangan tambah package baru bila yang di atas atau Flutter SDK sudah cukup.

## Perintah

```bash
flutter pub get
flutter run --dart-define=API_URL=http://10.0.2.2:8000/api/v1    # emulator
flutter run --dart-define=API_URL=http://192.168.x.x:8000/api/v1 # HP asli (IP laptop)
flutter analyze
flutter test
dart format .
flutter build apk --release --dart-define=API_URL=https://<domain>/api/v1
```

Backend lokal (di repo Laravel): `php artisan serve --host=0.0.0.0 --port=8000`. Domain Laragon `laundry.test` **tidak** bisa diakses dari HP/emulator.
HTTP (bukan HTTPS) saat development butuh `android:usesCleartextTraffic="true"`, **hanya** di `android/app/src/debug/AndroidManifest.xml`.
Base URL hanya dari `--dart-define=API_URL` (`String.fromEnvironment`), jangan di-hardcode.

Login seeder (toko "Laundry Demo"): `owner@laundry.test`, `kasir@laundry.test`, `kurir@laundry.test`, password `password`. (`admin@laundry.test` = superadmin, hanya web, ditolak di app.)

## Struktur

```
lib/
  main.dart
  core/        api_client.dart (dio + interceptor), auth (token, user, /me), theme.dart, format.dart, router.dart
  widgets/     komponen bersama: StatusBadge, RupiahText, EmptyState, ErrorView, PaginatedList
  features/
    dashboard/ order/ pelanggan/ tugas/ laporan/ pengeluaran/ bahan/ master/ profil/ struk/
      xxx_page.dart, xxx_provider.dart, xxx_model.dart (bila perlu)
```

Satu folder per fitur. Tanpa layer repository/usecase/clean-architecture: provider memanggil `ApiClient` langsung. Abstraksi baru hanya bila dipakai >1 fitur.

## Aturan API (WAJIB)

- Header setiap request: `Authorization: Bearer <token>`, `Accept: application/json`. Dipasang di **satu** interceptor dio.
- **401** → hapus token, kembali ke Login (token dicabut bila user dinonaktifkan owner).
- **402** → langganan toko habis: tampilkan layar penuh "Langganan habis, hubungi owner" dengan tombol Logout & Coba lagi (panggil `/me`). Jangan arahkan ke pembayaran; pembayaran langganan hanya di web owner.
- **403** → pesan "tidak punya akses" / fitur tidak termasuk paket, jangan crash.
- **422** → `{ message, errors: { field: [pesan] } }`: tampilkan pesan per field di bawah input; bila tidak ada field yang cocok, tampilkan `message` di snackbar.
- Aksi sukses → `{ message }`: tampilkan di snackbar.
- Pagination Laravel: `{ data, current_page, last_page, total }`. Infinite scroll memakai `?page=`. Order 15/halaman, pelanggan 20.
- Upload file: `POST` multipart (`FormData`) + field `_method=PUT`.
- Setelah login & saat app dibuka: `GET /me` → simpan `user`, `toko`, `langganan`, `status` (label status). **Label status diambil dari `/me`, jangan di-hardcode.**
- **Fitur per paket**: `langganan.fitur` berisi `antar_jemput`, `stok_bahan`, `laba_rugi`. Menu yang fiturnya tidak ada **disembunyikan** (mis. tanpa `antar_jemput`: tidak ada tombol jadwalkan antar/jemput & tidak ada menu Tugas). Bila `langganan.sisa_hari <= 7`, tampilkan banner kecil "Langganan berakhir dalam X hari" (khusus owner).
- Login superadmin ditolak server; akun owner/kasir/kurir hanya melihat data tokonya sendiri, app tidak perlu memilih toko.

## Aturan bisnis: server yang menentukan

- **Harga, subtotal, total, sisa, status bayar, potongan poin selalu dari server.** Form order baru boleh menampilkan *perkiraan* total, tapi angka final = response server. Jangan kirim harga dari app.
- Alur status order: `antrian → dicuci → disetrika → siap_diambil → diambil` (+ `batal`), dari `status.alur` di `/me`. Tombol "lanjut" cukup mengirim status berikutnya; validasi tetap di server.
- **Pesan WhatsApp tidak dirakit di app.** Pakai URL dari server (`wa.masuk|selesai|tagihan` di detail order, `wa_url` di list) lalu buka dengan `url_launcher` (`LaunchMode.externalApplication`).
- Uang = `int` Rupiah, tampil `Rp 15.000` (`NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0)`). Berat = `double` kg (`3,5 kg`). Tanggal dari server ISO-8601 → tampil `4 Des 2026 14.30`.
- Setelah aksi yang mengubah data (bayar, ubah status), **refresh dari server**; jangan mengubah state lokal secara manual.

## Role & navigasi

`user.role`: `owner`, `kasir`, `kurir`. Menu yang tidak boleh diakses role tersebut **disembunyikan** (server tetap memblokir dengan 403).

| Role | Bottom nav |
|---|---|
| owner, kasir | Beranda · Order · **Baru** (FAB tengah) · Pelanggan · Menu |
| kurir | Tugas · Profil |

Owner **wajib** bisa memakai semua fitur order di app (web tidak punya halaman order). Halaman back office owner (laporan, pengeluaran, bahan, layanan/parfum/metode/user, pengaturan) ada di **Menu**; opsional, karena utamanya di web (cukup link "Buka di web"). Bayar/perpanjang langganan **hanya di web**.

## Desain

Samakan dengan web agar terasa satu produk:
- Warna merek **satu saja**: navy `primary #0F4C81`, `secondary #1E6FB5`, hover/pressed `#0B3A63`, gelap `#082A49` untuk app bar/hero. Jangan menambah warna aksen lain.
- Hijau hanya untuk lunas/selesai/WhatsApp; merah hanya untuk error/hapus/terlambat/pengeluaran.
- Badge status (latar / teks): antrian slate, dicuci blue, disetrika amber, siap_diambil emerald, diambil gray, batal red; bayar: belum red, dp amber, lunas emerald.
- Font Poppins, radius kartu 16, target sentuh minimal 48dp, Material 3.
- Bahasa UI **Bahasa Indonesia**.
- Tiap halaman punya komposisi sesuai isinya (kanban/tab status untuk order, kartu untuk pelanggan, grafik untuk laporan); jangan satu template list untuk semua halaman. State kosong & error pakai ilustrasi/ikon yang relevan.

## Struk (printer thermal Bluetooth)

- Data dari `GET /order/{id}/struk` → `order` + `toko`. Lebar kertas dari `toko.ukuran_struk` (`58` = 32 karakter, `80` = 48 karakter).
- Isi struk (web tidak lagi punya cetak struk, aplikasi satu-satunya): nama toko, alamat, no HP, kode order, tanggal, item (`nama_layanan qty satuan × harga = subtotal`), diskon, potongan poin, biaya antar, total, dibayar, sisa, `footer_struk`. Tambahkan QR berisi `order.kode` untuk discan.
- Simpan alamat printer terakhir (boleh di `shared_preferences`); izin Bluetooth diminta saat pertama kali mencetak, bukan saat app dibuka.

## Testing

- `flutter test`: wajib untuk logika non-UI yang ada percabangan: parsing model dari JSON, format Rupiah/tanggal, pemetaan error 422 ke field, layout teks struk.
- Test **tidak boleh** memanggil server asli; gunakan JSON contoh dari [docs/api.md](docs/api.md).
- Jalankan `flutter analyze` dan `flutter test` sebelum menyatakan selesai.
