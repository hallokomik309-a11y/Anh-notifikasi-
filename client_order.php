<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
$api_key = trim(isset($data['api_key']) ? $data['api_key'] : '');
$client = find_client_by_key($api_key);
if (!$client) out_json(array('ok'=>false,'message'=>'api_key tidak valid'), 401);
$amount = clean_amount(isset($data['amount']) ? $data['amount'] : 0);
$method_code = strtoupper(trim(isset($data['method_code']) ? $data['method_code'] : (isset($data['method']) ? $data['method'] : '')));
$client_ref = trim(isset($data['ref_id']) ? $data['ref_id'] : (isset($data['client_ref']) ? $data['client_ref'] : ''));
$callback_url = trim(isset($data['callback_url']) ? $data['callback_url'] : $client['callback_url']);
if ($amount <= 0) out_json(array('ok'=>false,'message'=>'amount wajib lebih dari 0'), 422);
$method = find_payment_method($method_code);
if (!$method) out_json(array('ok'=>false,'message'=>'metode pembayaran tidak aktif / tidak ditemukan'), 404);

// Signature opsional: HMAC SHA256 api_key|ref_id|amount|method_code memakai secret_key.
if (!empty($data['signature']) && !empty($client['secret_key'])) {
    $base = $api_key . '|' . $client_ref . '|' . $amount . '|' . $method_code;
    $expected = hash_hmac('sha256', $base, $client['secret_key']);
    if (!hash_equals($expected, strtolower(trim($data['signature'])))) out_json(array('ok'=>false,'message'=>'signature salah'), 401);
}

if ($client_ref !== '') {
    $st = db()->prepare('SELECT * FROM orders WHERE client_code=? AND client_ref=? LIMIT 1');
    $st->execute(array($client['code'], $client_ref));
    $exist = $st->fetch();
    if ($exist) {
        out_json(array('ok'=>true,'message'=>'order sudah ada','order'=>$exist));
    }
}

$fee = !empty($method['fee_enabled']) ? intval($method['fee_amount']) : 0;
$unique = calc_unique($method, $amount);
$pay = $amount + $fee + $unique;
$trx = make_trx_id();
$st = db()->prepare('INSERT INTO orders(trx_id,client_code,client_ref,method_code,amount,fee_amount,unique_code,pay_amount,status,callback_url,raw_request,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW())');
$st->execute(array($trx,$client['code'],$client_ref,$method_code,$amount,$fee,$unique,$pay,'pending',$callback_url,json_encode($data, JSON_UNESCAPED_UNICODE)));
$order_id = db()->lastInsertId();
$order = get_order_by_trx($trx);
audit('client_order', 'order created '.$trx, $data);
out_json(array(
    'ok'=>true,
    'status'=>'pending',
    'trx_id'=>$trx,
    'client_ref'=>$client_ref,
    'amount'=>$amount,
    'fee_amount'=>$fee,
    'unique_code'=>$unique,
    'pay_amount'=>$pay,
    'expired_minutes'=>ORDER_EXPIRE_MINUTES,
    'payment_method'=>array(
        'code'=>$method['code'],
        'type'=>$method['type'],
        'name'=>$method['name'],
        'account_no'=>$method['account_no'],
        'account_name'=>$method['account_name'],
        'qris_text'=>$method['qris_text'],
        'qris_image_url'=>$method['qris_image_url'],
    ),
));
