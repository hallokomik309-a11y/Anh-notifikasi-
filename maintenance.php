<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$data = input_json();
require_admin($data);
require_device($data);
$action = isset($data['action']) ? trim($data['action']) : '';
$note = isset($data['note']) ? trim($data['note']) : 'maintenance dari APK';

function del_count($sql, $params = array()) {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

$deleted = array();

try {
    if ($action === 'clear_notifications') {
        $deleted['notifications'] = del_count('DELETE FROM notifications');
    } elseif ($action === 'clear_callback_logs') {
        $deleted['callback_logs'] = del_count('DELETE FROM callback_logs');
    } elseif ($action === 'clear_audit_logs') {
        $deleted['audit_logs'] = del_count('DELETE FROM audit_logs');
    } elseif ($action === 'clear_all_logs') {
        $deleted['notifications'] = del_count('DELETE FROM notifications');
        $deleted['callback_logs'] = del_count('DELETE FROM callback_logs');
        $deleted['audit_logs'] = del_count('DELETE FROM audit_logs');
    } elseif ($action === 'clear_finished_orders') {
        // Pending tidak dihapus supaya transaksi berjalan tetap aman.
        $deleted['callback_logs_for_finished_orders'] = del_count("DELETE cl FROM callback_logs cl INNER JOIN orders o ON o.id=cl.order_id WHERE o.status IN ('success','failed','expired')");
        $deleted['finished_orders'] = del_count("DELETE FROM orders WHERE status IN ('success','failed','expired')");
    } elseif ($action === 'clear_logs_and_finished_orders') {
        $deleted['notifications'] = del_count('DELETE FROM notifications');
        $deleted['callback_logs'] = del_count('DELETE FROM callback_logs');
        $deleted['audit_logs'] = del_count('DELETE FROM audit_logs');
        $deleted['finished_orders'] = del_count("DELETE FROM orders WHERE status IN ('success','failed','expired')");
    } else {
        out_json(array('ok'=>false, 'message'=>'action tidak dikenal', 'allowed'=>array('clear_notifications','clear_callback_logs','clear_audit_logs','clear_all_logs','clear_finished_orders','clear_logs_and_finished_orders')), 400);
    }
    audit('maintenance_'.$action, $note, array('deleted'=>$deleted));
    out_json(array('ok'=>true, 'message'=>'maintenance berhasil', 'action'=>$action, 'deleted'=>$deleted));
} catch (Exception $e) {
    out_json(array('ok'=>false, 'message'=>'maintenance gagal: '.$e->getMessage()), 500);
}
