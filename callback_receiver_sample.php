<?php
// Contoh endpoint milik client/reseller untuk menerima callback.
$raw = file_get_contents('php://input');
file_put_contents(__DIR__ . '/../callback_sample.log', date('c') . " " . $raw . "\n", FILE_APPEND);
header('Content-Type: application/json');
echo json_encode(array('ok'=>true,'message'=>'callback sample diterima'));
