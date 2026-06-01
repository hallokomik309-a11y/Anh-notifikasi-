<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
require_admin($data);
$orders = db()->query('SELECT * FROM orders ORDER BY id DESC LIMIT 30')->fetchAll();
$notifications = db()->query('SELECT id,app_name,package_name,amount,channel,regex_source,regex_name,matched_order_id,created_at FROM notifications ORDER BY id DESC LIMIT 30')->fetchAll();
$callbacks = db()->query('SELECT id,order_id,http_code,response,created_at FROM callback_logs ORDER BY id DESC LIMIT 20')->fetchAll();
$counts = array(
    'orders_pending' => intval(db()->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn()),
    'orders_finished' => intval(db()->query("SELECT COUNT(*) FROM orders WHERE status IN ('success','failed','expired')")->fetchColumn()),
    'notifications' => intval(db()->query("SELECT COUNT(*) FROM notifications")->fetchColumn()),
    'callback_logs' => intval(db()->query("SELECT COUNT(*) FROM callback_logs")->fetchColumn()),
    'audit_logs' => intval(db()->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn()),
);
out_json(array('ok'=>true,'counts'=>$counts,'orders'=>$orders,'notifications'=>$notifications,'callbacks'=>$callbacks));
