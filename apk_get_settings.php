<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
require_admin($data);
out_json(array('ok'=>true,'settings'=>active_settings()));
