<?php
include 'config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Midtrans will POST JSON to this endpoint
$payload = @file_get_contents('php://input');
if (!$payload) {
    http_response_code(400);
    exit('No payload');
}

$data = json_decode($payload, true);
if (!is_array($data)) {
    http_response_code(400);
    exit('Invalid JSON');
}

// Midtrans signature: SHA512(order_id + status_code + gross_amount + server_key)
$server_key = getenv('MIDTRANS_SERVER_KEY');
if ($server_key) {
    $signature = $data['signature_key'] ?? '';
    $expected = hash('sha512',
        ($data['order_id'] ?? '') .
        ($data['status_code'] ?? '') .
        ($data['gross_amount'] ?? '') .
        $server_key
    );
    if ($signature === '' || !hash_equals($expected, $signature)) {
        http_response_code(400);
        exit('Invalid signature');
    }
}
// Expected fields: order_id, transaction_status
$order_id = $data['order_id'] ?? null;
$status = $data['transaction_status'] ?? null;
if (!$order_id || !$status) {
    http_response_code(400);
    exit('Missing data');
}
// Map Midtrans transaction_status to our payment_status
$payment_status = null;
if ($status === 'capture' || $status === 'settlement') {
    $payment_status = 'paid';
} elseif ($status === 'deny' || $status === 'expire' || $status === 'cancel') {
    $payment_status = 'failed';
} else {
    $payment_status = 'pending';
}
$stmt = $conn->prepare('UPDATE orders SET payment_status = ? WHERE id = ?');
$stmt->bind_param('si', $payment_status, $order_id);
$stmt->execute();
if ($stmt->affected_rows > 0) {
    http_response_code(200);
    echo 'OK';
} else {
    http_response_code(500);
    echo 'Update failed';
}
$stmt->close();
?>