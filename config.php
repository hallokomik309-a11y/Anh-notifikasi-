<?php
// ANH H2H SERVER API ONLY
// Edit sesuai hosting/database kamu.

define('DB_HOST', 'localhost');
define('DB_NAME', 'anh_h2h');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Wajib sama dengan Admin Token di APK.
define('ADMIN_TOKEN', 'GANTI_TOKEN_ADMIN_RAHASIA');

// Device key boleh kosong jika kamu ingin mengikuti device_key hasil sync dari APK.
// Lebih aman isi sama dengan Device Key APK.
define('APK_DEVICE_KEY', '');

define('BASE_URL', 'https://domainkamu.com/h2h');
define('ORDER_EXPIRE_MINUTES', 30);
