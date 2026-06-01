<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
require_admin($data);
$trx_id = trim(isset($data['trx_id']) ? $data['trx_id'] : '');
$action = trim(isset($data['action']) ? $data['action'] : '');
$note = trim(isset($data['note']) ? $data['note'] : 'manual dari APK');
if ($trx_id === '') out_json(array('ok'=>false,'message'=>'trx_id wajib'), 422);
$order = get_order_by_trx($trx_id);
if (!$order) out_json(array('ok'=>false,'message'=>'order tidak ditemukan'), 404);

if ($action === 'success') {
    db()->prepare("UPDATE orders SET status='success', paid_at=IFNULL(paid_at,NOW()), updated_at=NOW() WHERE id=?")->execute(array($order['id']));
    $order = get_order_by_trx($trx_id);
    $cb = callback_order($order);
    audit('manual_success', $note, array('trx_id'=>$trx_id));
    out_json(array('ok'=>true,'message'=>'order manual sukses','order'=>$order,'callback'=>$cb));
}
if ($action === 'failed') {
    db()->prepare("UPDATE orders SET status='failed', updated_at=NOW() WHERE id=?")->execute(array($order['id']));
    $order = get_order_by_trx($trx_id);
    $cb = callback_order($order);
    audit('manual_failed', $note, array('trx_id'=>$trx_id));
    out_json(array('ok'=>true,'message'=>'order manual gagal','order'=>$order,'callback'=>$cb));
}
if ($action === 'resend_callback') {
    $cb = callback_order($order);
    audit('resend_callback', $note, array('trx_id'=>$trx_id));
    out_json(array('ok'=>true,'message'=>'callback dikirim ulang','order'=>$order,'callback'=>$cb));
}
out_json(array('ok'=>false,'message'=>'action tidak dikenal'), 422);
