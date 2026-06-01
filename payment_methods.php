<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$rows = db()->query('SELECT code,type,name,account_no,account_name,qris_text,qris_image_url,fee_enabled,fee_amount,unique_enabled,unique_min,unique_max FROM payment_methods WHERE active=1 ORDER BY type,name')->fetchAll();
out_json(array('ok'=>true,'methods'=>$rows));
