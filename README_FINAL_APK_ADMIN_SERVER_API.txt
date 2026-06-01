ANH H2H FINAL - APK ADMIN + SERVER API ONLY

STRUKTUR:
1. apk-admin-source/
   - Source APK untuk build di GitHub Actions.
   - Semua pengaturan admin ada di dalam APK.
   - Tidak ada dashboard website.

2. server-api-only/
   - API kecil di hosting.
   - Tidak ada halaman admin website.
   - Dipakai client/reseller untuk order/status.
   - Dipakai APK untuk sinkron pengaturan dan kirim notifikasi.

YANG BISA DIKLIK / DIUBAH / DIHAPUS DI APK:
- Pengaturan server API dan device key.
- Pilih aplikasi pemicu notifikasi.
- Tambah/edit/hapus bank.
- Tambah/edit/hapus e-wallet.
- Tambah/edit/hapus QRIS.
- Biaya admin / non biaya admin per metode.
- Kode unik aktif/nonaktif per metode.
- Tambah/edit/hapus regex manual.
- Auto regex tersimpan jika belum ada regex cocok.
- Client API / reseller tambah/edit/hapus.
- Batasan notifikasi.
- Manual sukses/gagal transaksi.
- Kirim ulang callback.
- Hapus log lokal APK.
- Hapus log server.
- Hapus riwayat transaksi success/failed/expired.

ALUR:
Client/reseller minta API ke kamu -> kamu buat client API di APK -> sinkron ke server.
Client buat order ke server API -> server kasih nominal/metode bayar.
User bayar ke rekening/e-wallet/QRIS kamu.
HP kamu menerima notifikasi.
APK baca notifikasi dan parsing regex.
APK kirim ke server.
Server cocokkan nominal dengan transaksi pending.
Server kirim callback success/failed ke client.

REGEX:
Prioritas regex: manual dulu -> auto lama -> auto baru.
Manual regex yang kamu buat tidak ditimpa auto regex.
Kalau tidak ada regex cocok tapi nominal terbaca, auto regex dibuat dan tersimpan.

LOG / RIWAYAT:
APK menyimpan log lokal maksimal 100 data terbaru.
Menu Log & Riwayat bisa hapus log lokal agar APK tidak berat.
Menu itu juga bisa hapus log server dan riwayat transaksi selesai/gagal/expired.
Transaksi pending tidak dihapus agar transaksi berjalan tetap aman.

BUILD APK DI GITHUB:
1. Upload isi folder apk-admin-source ke repo GitHub.
2. Buka tab Actions.
3. Jalankan Build ANH H2H Admin APK.
4. Download artifact APK.

INSTALL SERVER:
1. Upload folder server-api-only ke hosting.
2. Import server-api-only/install.sql ke database.
3. Edit server-api-only/config.php.
4. Isi BASE_URL, DB, ADMIN_TOKEN, dan APK_DEVICE_KEY.
5. Di APK isi Base URL sesuai domain server.
6. Klik Sinkronkan Semua Pengaturan ke Server.

ENDPOINT CLIENT:
- /api/client_order.php
- /api/status.php
- /api/payment_methods.php

ENDPOINT APK:
- /api/apk_sync_settings.php
- /api/apk_notify.php
- /api/manual_order.php
- /api/maintenance.php
