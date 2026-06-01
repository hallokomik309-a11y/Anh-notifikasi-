<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
$device_key = require_device($data);
$app = trim(isset($data['not_app_name']) ? $data['not_app_name'] : '');
$pkg = trim(isset($data['package_name']) ? $data['package_name'] : '');
$title = isset($data['not_title']) ? $data['not_title'] : '';
$text = isset($data['not_text']) ? $data['not_text'] : (isset($data['notification']) ? $data['notification'] : '');
$amount = clean_amount(isset($data['amount']) ? $data['amount'] : 0);
$channel = trim(isset($data['channel']) ? $data['channel'] : $app);
$regex_source = trim(isset($data['regex_source']) ? $data['regex_source'] : '');
$regex_name = trim(isset($data['regex_name']) ? $data['regex_name'] : '');
$trx_type = trim(isset($data['trx_type']) ? $data['trx_type'] : 'success');

$st = db()->prepare('INSERT INTO notifications(device_key,app_name,package_name,title,text,amount,channel,regex_source,regex_name,trx_type,raw_json,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())');
$st->execute(array($device_key,$app,$pkg,$title,$text,$amount,$channel,$regex_source,$regex_name,$trx_type,json_encode($data, JSON_UNESCAPED_UNICODE)));
$notif_id = db()->lastInsertId();

if ($amount <= 0) out_json(array('ok'=>true,'message'=>'notifikasi tersimpan, nominal kosong','matched'=>false,'notification_id'=>$notif_id));

// Cocokkan pending order berdasarkan total bayar/pay_amount. Method/channel hanya pendukung, nominal unik tetap utama.
$st = db()->prepare("SELECT * FROM orders WHERE status='pending' AND pay_amount=? AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE) ORDER BY id ASC LIMIT 1");
$st->execute(array($amount, ORDER_EXPIRE_MINUTES));
$order = $st->fetch();

if (!$order) {
    // fallback kalau channel sama dan amount sama, untuk metode tanpa kode unik/biaya
    $st = db()->prepare("SELECT * FROM orders WHERE status='pending' AND amount=? AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE) ORDER BY id ASC LIMIT 1");
    $st->execute(array($amount, ORDER_EXPIRE_MINUTES));
    $order = $st->fetch();
}

if (!$order) {
    out_json(array('ok'=>true,'message'=>'notifikasi tersimpan, belum ada order cocok','matched'=>false,'amount'=>$amount,'notification_id'=>$notif_id));
}

if ($trx_type === 'failed' || $trx_type === 'refund') {
    db()->prepare("UPDATE orders SET status='failed', updated_at=NOW() WHERE id=? AND status='pending'")->execute(array($order['id']));
} else {
    db()->prepare("UPDATE orders SET status='success', paid_at=NOW(), updated_at=NOW() WHERE id=? AND status='pending'")->execute(array($order['id']));
}
$order = get_order_by_trx($order['trx_id']);
db()->prepare('UPDATE notifications SET matched_order_id=? WHERE id=?')->execute(array($order['id'], $notif_id));
$cb = callback_order($order);
audit('apk_notify_match', 'notification matched order '.$order['trx_id'], array('notification_id'=>$notif_id,'order'=>$order));
out_json(array('ok'=>true,'matched'=>true,'message'=>'order cocok','trx_id'=>$order['trx_id'],'status'=>$order['status'],'callback'=>$cb));
