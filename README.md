# ANH H2H APK Admin + Server API Only

Versi ini sesuai alur: **semua pengaturan dari APK**, server hanya API, tidak ada dashboard website.

## Struktur

```text
apk-admin-source/
  Source APK admin + notification listener
  Build di GitHub Actions menjadi APK

server-api-only/
  API PHP + database SQL
  Tidak ada dashboard admin website
```

## Alur

```text
Kamu buka APK
↓
Atur pemicu APK, rekening bank, e-wallet, QRIS, biaya admin, kode unik, regex, client API
↓
APK sinkron pengaturan ke server API
↓
Client/reseller request order ke server API
↓
User bayar ke rekening/e-wallet/QRIS kamu
↓
HP kamu menerima notifikasi
↓
APK membaca notifikasi
↓
Regex manual dicek dulu
↓
Kalau tidak cocok, auto regex lama dicek
↓
Kalau tetap belum ada, APK buat auto regex baru dari notifikasi
↓
APK kirim notifikasi ke server
↓
Server cocokkan nominal/pay_amount dengan transaksi pending
↓
Server kirim callback success/failed ke client
```

## Yang bisa diedit/hapus/tambah di APK

- Pemicu notifikasi
- Rekening bank
- E-wallet
- QRIS
- Biaya admin / non biaya admin
- Kode unik aktif/nonaktif
- Regex manual
- Auto regex
- Client API/reseller
- Manual sukses/gagal
- Kirim ulang callback
- Batasan notifikasi
- Device key dan admin token

## Install server

1. Upload folder `server-api-only` ke hosting, contoh `public_html/h2h/`.
2. Buat database MySQL.
3. Import `server-api-only/install.sql`.
4. Edit `server-api-only/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'nama_database');
define('DB_USER', 'user_database');
define('DB_PASS', 'password_database');
define('ADMIN_TOKEN', 'token_rahasia_sama_dengan_apk');
define('BASE_URL', 'https://domainkamu.com/h2h');
```

5. Tes buka:

```text
https://domainkamu.com/h2h/api/ping.php
```

## Build APK di GitHub

1. Upload isi folder `apk-admin-source` ke repository GitHub.
2. Buka tab **Actions**.
3. Pilih **Build ANH H2H Admin APK**.
4. Klik **Run workflow**.
5. Download artifact `ANH-H2H-Admin-debug-apk`.

## Setelah APK terpasang

1. Buka APK.
2. Isi **Pengaturan Server API**:
   - Base URL: `https://domainkamu.com/h2h`
   - Admin token: sama dengan `ADMIN_TOKEN` di `config.php`
3. Pilih **Pemicu Notifikasi**.
4. Tambah/edit rekening bank, QRIS, e-wallet.
5. Tambah client API/reseller.
6. Klik **Sinkronkan Semua Pengaturan ke Server**.
7. Aktifkan akses notifikasi Android.

## Endpoint untuk client/reseller

```text
POST /api/client_order.php
GET/POST /api/status.php
GET /api/payment_methods.php
```

Contoh order:

```json
{
  "api_key": "api_key_client",
  "ref_id": "INV001",
  "amount": 50000,
  "method_code": "DANA",
  "callback_url": "https://website-client.com/callback"
}
```

Response:

```json
{
  "ok": true,
  "status": "pending",
  "trx_id": "ANH...",
  "amount": 50000,
  "fee_amount": 0,
  "unique_code": 123,
  "pay_amount": 50123
}
```

## Manual jika saldo sudah diterima tapi user belum masuk

Di APK buka:

```text
Transaksi & Manual → Manual Sukses / Kirim Ulang Callback
```

Masukkan `trx_id`, lalu server akan ubah status dan kirim callback ulang.
