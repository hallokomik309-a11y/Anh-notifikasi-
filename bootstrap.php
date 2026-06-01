<?php
require_once __DIR__ . '/../config.php';

function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));
    return $pdo;
}

function input_json() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = $_POST;
    if (!is_array($data)) $data = array();
    return $data;
}

function out_json($arr, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function header_value($name) {
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return isset($_SERVER[$key]) ? trim($_SERVER[$key]) : '';
}

function admin_token_from_request($data = null) {
    if ($data === null) $data = array();
    $h = header_value('X-Admin-Token');
    if ($h !== '') return $h;
    if (isset($data['admin_token'])) return trim($data['admin_token']);
    if (isset($_GET['admin_token'])) return trim($_GET['admin_token']);
    return '';
}

function require_admin($data = null) {
    $token = admin_token_from_request($data);
    if (!defined('ADMIN_TOKEN') || ADMIN_TOKEN === '' || !hash_equals(ADMIN_TOKEN, $token)) {
        out_json(array('ok' => false, 'message' => 'admin token salah'), 401);
    }
}

function require_device($data = null) {
    if ($data === null) $data = array();
    $key = header_value('X-Device-Key');
    if ($key === '' && isset($data['device_key'])) $key = trim($data['device_key']);
    $expected = defined('APK_DEVICE_KEY') ? APK_DEVICE_KEY : '';
    if ($expected === '') {
        $synced = get_setting('device_key', '');
        $expected = is_string($synced) ? $synced : '';
    }
    if ($expected !== '' && !hash_equals($expected, $key)) out_json(array('ok' => false, 'message' => 'device key salah'), 401);
    return $key;
}

function get_setting($name, $default = null) {
    $st = db()->prepare('SELECT value FROM settings WHERE name=? LIMIT 1');
    $st->execute(array($name));
    $row = $st->fetch();
    if (!$row) return $default;
    $v = json_decode($row['value'], true);
    return $v === null ? $row['value'] : $v;
}

function set_setting($name, $value) {
    $json = is_string($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : json_encode($value, JSON_UNESCAPED_UNICODE);
    $st = db()->prepare('INSERT INTO settings(name,value,updated_at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE value=VALUES(value), updated_at=NOW()');
    $st->execute(array($name, $json));
}

function active_settings() {
    return array(
        'device_key' => get_setting('device_key', ''),
        'selected_apps' => get_setting('selected_apps', array()),
        'payment_methods' => get_setting('payment_methods', array()),
        'regex_manual' => get_setting('regex_manual', array()),
        'regex_auto' => get_setting('regex_auto', array()),
        'clients' => get_setting('clients', array()),
        'limits' => get_setting('limits', array()),
        'updated_at' => get_setting('updated_at', ''),
    );
}

function sync_settings_from_apk($data) {
    $names = array('device_key','selected_apps','payment_methods','regex_manual','regex_auto','clients','limits','updated_at');
    foreach ($names as $n) if (array_key_exists($n, $data)) set_setting($n, $data[$n]);
    sync_payment_methods(isset($data['payment_methods']) && is_array($data['payment_methods']) ? $data['payment_methods'] : array());
    sync_clients(isset($data['clients']) && is_array($data['clients']) ? $data['clients'] : array());
}

function sync_payment_methods($list) {
    db()->exec('UPDATE payment_methods SET active=0');
    foreach ($list as $m) {
        if (!is_array($m)) continue;
        $code = strtoupper(trim(isset($m['code']) ? $m['code'] : ''));
        if ($code === '') continue;
        $st = db()->prepare('INSERT INTO payment_methods(code,type,name,account_no,account_name,qris_text,qris_image_url,fee_enabled,fee_amount,unique_enabled,unique_min,unique_max,active,raw_json,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE type=VALUES(type), name=VALUES(name), account_no=VALUES(account_no), account_name=VALUES(account_name), qris_text=VALUES(qris_text), qris_image_url=VALUES(qris_image_url), fee_enabled=VALUES(fee_enabled), fee_amount=VALUES(fee_amount), unique_enabled=VALUES(unique_enabled), unique_min=VALUES(unique_min), unique_max=VALUES(unique_max), active=VALUES(active), raw_json=VALUES(raw_json), updated_at=NOW()');
        $st->execute(array(
            $code,
            strtoupper(trim(isset($m['type']) ? $m['type'] : 'BANK')),
            trim(isset($m['name']) ? $m['name'] : $code),
            trim(isset($m['account_no']) ? $m['account_no'] : ''),
            trim(isset($m['account_name']) ? $m['account_name'] : ''),
            isset($m['qris_text']) ? $m['qris_text'] : '',
            isset($m['qris_image_url']) ? $m['qris_image_url'] : '',
            !empty($m['fee_enabled']) ? 1 : 0,
            intval(isset($m['fee_amount']) ? $m['fee_amount'] : 0),
            array_key_exists('unique_enabled',$m) ? (!empty($m['unique_enabled']) ? 1 : 0) : 1,
            intval(isset($m['unique_min']) ? $m['unique_min'] : 1),
            intval(isset($m['unique_max']) ? $m['unique_max'] : 999),
            !empty($m['enabled']) ? 1 : 0,
            json_encode($m, JSON_UNESCAPED_UNICODE),
        ));
    }
}

function sync_clients($list) {
    db()->exec('UPDATE clients SET active=0');
    foreach ($list as $c) {
        if (!is_array($c)) continue;
        $api = trim(isset($c['api_key']) ? $c['api_key'] : '');
        if ($api === '') continue;
        $code = trim(isset($c['code']) ? $c['code'] : substr(md5($api),0,8));
        $st = db()->prepare('INSERT INTO clients(code,name,api_key,secret_key,callback_url,active,raw_json,updated_at) VALUES(?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE code=VALUES(code), name=VALUES(name), secret_key=VALUES(secret_key), callback_url=VALUES(callback_url), active=VALUES(active), raw_json=VALUES(raw_json), updated_at=NOW()');
        $st->execute(array(
            $code,
            trim(isset($c['name']) ? $c['name'] : $code),
            $api,
            trim(isset($c['secret_key']) ? $c['secret_key'] : ''),
            trim(isset($c['callback_url']) ? $c['callback_url'] : ''),
            !empty($c['enabled']) ? 1 : 0,
            json_encode($c, JSON_UNESCAPED_UNICODE),
        ));
    }
}

function find_client_by_key($api_key) {
    $st = db()->prepare('SELECT * FROM clients WHERE api_key=? AND active=1 LIMIT 1');
    $st->execute(array($api_key));
    return $st->fetch();
}

function find_payment_method($code) {
    $st = db()->prepare('SELECT * FROM payment_methods WHERE code=? AND active=1 LIMIT 1');
    $st->execute(array(strtoupper(trim($code))));
    return $st->fetch();
}

function clean_amount($x) {
    $n = preg_replace('/[^0-9]/', '', (string)$x);
    $n = ltrim($n, '0');
    return $n === '' ? 0 : intval($n);
}

function make_trx_id() {
    return 'ANH' . date('ymdHis') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

function calc_unique($method, $amount) {
    if (empty($method['unique_enabled'])) return 0;
    $min = intval($method['unique_min']);
    $max = intval($method['unique_max']);
    if ($min < 0) $min = 0;
    if ($max <= $min) $max = $min + 999;
    for ($i=0; $i<20; $i++) {
        $u = random_int($min, $max);
        $pay = intval($amount) + (!empty($method['fee_enabled']) ? intval($method['fee_amount']) : 0) + $u;
        $st = db()->prepare("SELECT id FROM orders WHERE pay_amount=? AND status='pending' AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE) LIMIT 1");
        $st->execute(array($pay, ORDER_EXPIRE_MINUTES));
        if (!$st->fetch()) return $u;
    }
    return random_int($min, $max);
}

function callback_order($order) {
    if (!$order || empty($order['callback_url'])) return array('sent' => false, 'code' => 0, 'response' => 'callback_url kosong');
    $payload = array(
        'trx_id' => $order['trx_id'],
        'client_ref' => $order['client_ref'],
        'status' => $order['status'],
        'amount' => intval($order['amount']),
        'fee_amount' => intval($order['fee_amount']),
        'unique_code' => intval($order['unique_code']),
        'pay_amount' => intval($order['pay_amount']),
        'method_code' => $order['method_code'],
        'paid_at' => $order['paid_at'],
    );
    $ch = curl_init($order['callback_url']);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
    ));
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) $res = $err;
    db()->prepare('UPDATE orders SET callback_status=?, callback_response=?, updated_at=NOW() WHERE id=?')->execute(array($code >= 200 && $code < 300 ? 'sent' : 'failed', (string)$res, $order['id']));
    db()->prepare('INSERT INTO callback_logs(order_id,url,payload,http_code,response,created_at) VALUES(?,?,?,?,?,NOW())')->execute(array($order['id'], $order['callback_url'], json_encode($payload, JSON_UNESCAPED_UNICODE), intval($code), (string)$res));
    return array('sent' => $code >= 200 && $code < 300, 'code' => intval($code), 'response' => (string)$res);
}

function get_order_by_trx($trx_id) {
    $st = db()->prepare('SELECT * FROM orders WHERE trx_id=? LIMIT 1');
    $st->execute(array($trx_id));
    return $st->fetch();
}

function audit($action, $note, $raw = null) {
    db()->prepare('INSERT INTO audit_logs(action,note,raw_json,created_at) VALUES(?,?,?,NOW())')->execute(array($action, $note, $raw === null ? null : json_encode($raw, JSON_UNESCAPED_UNICODE)));
}
