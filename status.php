<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
if (empty($data)) $data = $_GET;
$api_key = trim(isset($data['api_key']) ? $data['api_key'] : '');
$client = find_client_by_key($api_key);
if (!$client) out_json(array('ok'=>false,'message'=>'api_key tidak valid'), 401);
$trx_id = trim(isset($data['trx_id']) ? $data['trx_id'] : '');
$ref = trim(isset($data['ref_id']) ? $data['ref_id'] : (isset($data['client_ref']) ? $data['client_ref'] : ''));
if ($trx_id !== '') {
    $st = db()->prepare('SELECT * FROM orders WHERE trx_id=? AND client_code=? LIMIT 1');
    $st->execute(array($trx_id, $client['code']));
} else {
    $st = db()->prepare('SELECT * FROM orders WHERE client_ref=? AND client_code=? ORDER BY id DESC LIMIT 1');
    $st->execute(array($ref, $client['code']));
}
$order = $st->fetch();
if (!$order) out_json(array('ok'=>false,'message'=>'order tidak ditemukan'), 404);
out_json(array('ok'=>true,'order'=>$order));
