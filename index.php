<?php
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
  'ok'=>true,
  'name'=>'ANH H2H Server API Only',
  'message'=>'Tidak ada dashboard website. Semua pengaturan dari APK admin.',
  'endpoints'=>array('api/ping.php','api/client_order.php','api/status.php','api/payment_methods.php','api/apk_notify.php','api/apk_sync_settings.php','api/manual_order.php')
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
