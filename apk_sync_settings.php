<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
require_admin($data);
sync_settings_from_apk($data);
audit('apk_sync_settings', 'settings synced from APK', array('keys'=>array_keys($data)));
out_json(array('ok'=>true,'message'=>'settings tersimpan','settings'=>active_settings()));
