<?php
require_once __DIR__.'/lib.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();
$id = $_POST['id'] ?? '';
$orders = read_json(ORDERS_FILE);
$found = false;
foreach ($orders as &$order) {
    if (($order['id'] ?? '') !== $id) continue;
    if (($order['status'] ?? '') !== 'paid') {
        $order['status'] = 'paid';
        $order['paid_at'] = date(DATE_ATOM);
        $order['payment']['status'] = 'manually_verified';
        $order['payment']['verified_by'] = current_user()['username'];
        $order['payment']['verification_note'] = 'Petugas memeriksa dana masuk pada aplikasi merchant/bank.';
    }
    $found = true;
    break;
}
unset($order);
if (!$found) { http_response_code(404); exit('Transaksi tidak ditemukan.'); }
write_json(ORDERS_FILE, $orders);
redirect('receipt.php?id='.rawurlencode($id).'&paid=1');
