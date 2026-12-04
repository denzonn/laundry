# API Aplikasi Android

Base URL: `https://<domain>/api/v1` · Semua request & response JSON.

## Autentikasi

1. `POST /login` body `{ email, password, device_name }` → `{ token, user }` (maks 6 percobaan/menit).
2. Setiap request berikutnya kirim header:
   ```
   Authorization: Bearer <token>
   Accept: application/json
   ```
3. `GET /me` → `{ user, toko, status: { alur, order, bayar, pengiriman } }` (label status, jangan di-hardcode di app).
4. `POST /logout` → mencabut token perangkat ini.

User yang dinonaktifkan owner otomatis kehilangan semua token-nya (app dapat `401` → kembali ke layar login).

## Format response

| Kode | Arti | Body |
|---|---|---|
| 200 | sukses | data, atau `{ message }` untuk aksi |
| 401 | token salah/kedaluwarsa | `{ message }` → arahkan ke login |
| 403 | role tidak boleh | `{ message }` |
| 404 | data tidak ada | `{ message }` |
| 422 | validasi / aturan bisnis | `{ message, errors: { field: [pesan] } }` |

List besar memakai pagination Laravel: `{ data: [...], current_page, last_page, total, ... }`, halaman lewat `?page=`.
Upload file (`foto`, `logo`, bukti pengeluaran): `POST` multipart + field `_method=PUT`.
Uang = integer Rupiah, berat = desimal kg, tanggal ISO-8601.

## Endpoint

Role: **S** = semua user login, **OK** = owner & kasir, **O** = owner, **K** = kurir.

### Akun
| Method | Path | Role | Keterangan |
|---|---|---|---|
| PUT | `/profil` | S | `name, email, no_hp?, foto?` |
| PUT | `/profil/password` | S | `current_password, password, password_confirmation` |

### Kasir: order & pelanggan
| Method | Path | Role | Keterangan |
|---|---|---|---|
| GET | `/dashboard` | OK | ringkasan hari ini; owner juga `grafik`, `pendapatanHariIni`, `piutang`, `bahanMenipis` |
| GET | `/pelanggan?search=` | OK | paginate 20 |
| POST | `/pelanggan` | OK | `nama, no_hp, alamat?, catatan?` → `{ message, data }` |
| PUT/DELETE | `/pelanggan/{id}` | OK | |
| GET | `/pelanggan/{id}/orders` | OK | 5 order terakhir, total, poin & riwayat poin |
| GET | `/order?search=&status=&status_bayar=&start=&end=` | OK | paginate 15 + `counts` per status; `wa_url` pada order siap diambil |
| GET | `/order/form` | OK | `layanan`, `parfum`, `metode` aktif + `toko` (untuk form order baru) |
| POST | `/order` | OK | lihat contoh di bawah → `{ message, data: { id, kode } }` |
| GET | `/order/{id}` | OK | `order` (items, logs, pembayaran, pengiriman), `metode`, `kurir`, `wa: { masuk, selesai, tagihan }` |
| GET | `/order/{id}/struk` | OK | `order` + `toko` (untuk cetak printer Bluetooth) |
| PATCH | `/order/{id}/status` | OK | `status` (antrian→dicuci→disetrika→siap_diambil→diambil, atau `batal`), `catatan?` |
| POST | `/order/{id}/bayar` | OK | `jumlah, metode_pembayaran_id, catatan?` |
| GET | `/pengiriman?tanggal=&status=&kurir=` | OK | jadwal antar-jemput per tanggal |
| POST | `/order/{id}/pengiriman` | OK | `jenis (jemput/antar), alamat, jadwal, kurir_id?, biaya?, catatan?` |
| PUT | `/pengiriman/{id}` | OK | ubah jadwal / kurir |

Contoh `POST /order`:
```json
{
  "pelanggan_id": 1,
  "parfum_id": 2,
  "items": [{ "layanan_id": 1, "qty": 3.5 }, { "layanan_id": 4, "qty": 1 }],
  "diskon": 0, "biaya_antar": 0, "poin_ditukar": 0,
  "bayar": 20000, "metode_pembayaran_id": 1,
  "estimasi_selesai": null, "catatan": "pisahkan baju putih"
}
```
Harga & total **selalu dihitung server**; app hanya menampilkan perkiraan.

### Kurir
| Method | Path | Role | Keterangan |
|---|---|---|---|
| GET | `/tugas` | K | tugas aktif + yang selesai hari ini |
| PATCH | `/pengiriman/{id}/status` | K, OK | `status`; kurir hanya tugas miliknya |

### Owner
| Method | Path | Keterangan |
|---|---|---|
| GET/POST, PUT/DELETE `{id}`, PATCH `{id}/toggle` | `/layanan`, `/parfum`, `/metode-pembayaran`, `/user` | master data (`/user` paginate, `?search=&role=`) |
| GET | `/laporan/pendapatan`, `/laporan/order`, `/laporan/laba-rugi` | `?start=Y-m-d&end=Y-m-d` (default bulan ini) |
| GET | `/laporan/piutang` | semua order belum lunas |
| GET/POST, PUT/DELETE `{id}` | `/pengeluaran` | `?bulan=Y-m&kategori=`; kategori: `/pengeluaran/kategori` |
| GET/POST, PUT/DELETE `{id}` | `/bahan` | stok: `POST /bahan/{id}/mutasi`, `GET /bahan/{id}/riwayat` |
| GET/PUT | `/pengaturan` | profil toko, struk, template WA, poin |
