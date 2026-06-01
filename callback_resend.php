<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
require_admin($data);
$trx_id = trim(isset($data['trx_id']) ? $data['trx_id'] : '');
if ($trx_id === '') out_json(array('ok'=>false,'message'=>'trx_id wajib'), 422);
$order = get_order_by_trx($trx_id);
if (!$order) out_json(array('ok'=>false,'message'=>'order tidak ditemukan'), 404);
$cb = callback_order($order);
audit('resend_callback', 'resend dari endpoint callback_resend', array('trx_id'=>$trx_id));
out_json(array('ok'=>true,'message'=>'callback dikirim ulang','order'=>$order,'callback'=>$cb));
