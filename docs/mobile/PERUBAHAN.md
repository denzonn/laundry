# Perubahan Backend untuk Aplikasi Android

Daftar perubahan di backend yang **wajib disesuaikan di aplikasi**. Terbaru di atas.
Setelah membaca, salin ulang [api.md](../api.md) dan [CLAUDE.md](CLAUDE.md) ke repo Flutter.

## 2026-12-05: SaaS multi-toko + langganan, web hanya back office owner

### Checklist perbaikan di app

- [ ] **402 Payment Required** → layar penuh "Langganan toko habis, hubungi owner" (tombol *Coba lagi* = `GET /me`, *Logout*). Muncul di semua endpoint kecuali `/me`, `/logout`, `/profil`. Jangan arahkan ke pembayaran; bayar langganan hanya di web owner.
- [ ] **403** juga berarti **fitur tidak termasuk paket** (bukan hanya role). Tampilkan `message`, jangan crash.
- [ ] Simpan `langganan` dari `GET /me`:
  ```json
  "langganan": { "aktif": true, "paket": "pro", "aktif_sampai": "2026-12-12T15:59:59.000000Z", "sisa_hari": 7, "fitur": ["antar_jemput", "stok_bahan", "laba_rugi"] }
  ```
  - Tanpa `antar_jemput` → sembunyikan menu Tugas (kurir), tombol jadwalkan antar/jemput, daftar pengiriman, pilihan role kurir.
  - Tanpa `stok_bahan` → sembunyikan menu Bahan.
  - Tanpa `laba_rugi` → sembunyikan laporan laba rugi.
  - `aktif_sampai` = UTC (`toLocal()` sebelum ditampilkan); `sisa_hari` dihitung server per hari kalender.
  - `sisa_hari <= 7` → banner "Langganan berakhir dalam X hari" (hanya owner).
  - Kurir di toko tanpa `antar_jemput` → `/tugas` 403: tampilkan pesan, sisanya Profil & Logout.
- [ ] **`POST /order`** response sekarang `{ message, data: { id, kode } }` (key `redirect` **dihapus**). Setelah simpan, buka detail order pakai `data.id`.
- [ ] **Owner juga memakai app untuk order** (web tidak punya halaman order/pelanggan/antar-jemput lagi). Login owner harus mendapat bottom nav yang sama dengan kasir + menu owner. **Batal order hanya owner.**
- [ ] **Cetak struk hanya di app** (`GET /order/{id}/struk` → `order` + `toko`). Web tidak punya cetak struk lagi.
- [ ] **WhatsApp hanya manual**: buka `wa.masuk|selesai|tagihan` (detail order) / `wa_url` (list, order `siap_diambil`) dengan `url_launcher`. Tidak ada lagi pengiriman WA otomatis di server; jangan berasumsi pelanggan sudah dikirimi pesan.
- [ ] Link lacak di pesan WA sekarang `/lacak/{slug-toko}/{kode}` (kode order hanya unik per toko). Bila app menampilkan/scan link lacak, ambil dari server, jangan rakit sendiri.
- [ ] Error login baru (422 di `email`): akun superadmin platform ditolak ("Akun admin platform hanya bisa masuk lewat web."). Akun nonaktif tetap ditolak.
- [ ] Tambah user (`POST /user`, owner) bisa 422 karena **batas user paket** (Basic 2, Pro 6, Bisnis tanpa batas) (error di field `name`) atau role kurir tanpa fitur `antar_jemput` (error di field `role`).

### Yang tidak berubah

- Bentuk response endpoint lain (`/order`, `/order/{id}`, `/order/form`, `/pelanggan`, `/pengiriman`, `/tugas`, laporan, master) sama. `tugas[].order.sisa` tetap ada.
- Token Sanctum, header, pagination, upload `_method=PUT`.
- Semua data otomatis milik toko user yang login; **app tidak perlu memilih/mengirim toko**.

### Info

- Paket: Basic Rp20.000, Pro Rp45.000, Bisnis Rp75.000 / bulan. Toko baru daftar di web `/daftar` → **trial 7 hari** paket Pro.
- Kasir & kurir **tidak bisa login web** lagi, aplikasi satu-satunya akses mereka.
- Login demo (toko "Laundry Demo", password `password`): `owner@laundry.test`, `kasir@laundry.test`, `kurir@laundry.test`. `admin@laundry.test` = superadmin, web saja.
- Uji 402 lokal: di repo backend `php artisan tinker` → `App\Models\Pengaturan::first()->forceFill(['aktif_sampai' => now()->subDay()])->save();`
