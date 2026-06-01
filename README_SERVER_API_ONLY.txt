ANH H2H SERVER API ONLY

Server ini tidak punya dashboard website. Semua pengaturan dari APK.

Install:
1. Upload folder ini ke hosting, contoh public_html/h2h.
2. Import install.sql ke MySQL.
3. Edit config.php.
4. Buka /api/ping.php untuk tes.
5. Di APK isi Base URL ke folder ini, contoh https://domainkamu.com/h2h.
6. Klik Sinkronkan Semua Pengaturan ke Server dari APK.

Endpoint utama:
- api/apk_sync_settings.php  : APK sinkron pengaturan
- api/apk_notify.php         : APK kirim notifikasi masuk
- api/client_order.php       : client/reseller buat order
- api/status.php             : client/reseller cek status
- api/payment_methods.php    : daftar metode bayar aktif
- api/manual_order.php       : manual sukses/gagal/resend dari APK
- api/apk_admin_data.php     : APK cek transaksi/log server

MAINTENANCE DARI APK:
Endpoint /api/maintenance.php dipakai APK untuk membersihkan data agar ringan:
- clear_all_logs = hapus notifications, callback_logs, audit_logs
- clear_finished_orders = hapus orders dengan status success/failed/expired, pending aman
- clear_logs_and_finished_orders = hapus log + riwayat selesai
