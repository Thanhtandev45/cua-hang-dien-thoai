<?php
require_once __DIR__ . '/../_bootstrap.php';
require_method('POST');
require_admin();
require_csrf();

$body = get_json_body();
$id = isset($body['id']) ? (int)$body['id'] : 0;
$status = isset($body['status']) ? $body['status'] : '';
$paymentStatus = isset($body['payment_status']) ? $body['payment_status'] : '';

$allowedStatus = array('pending', 'confirmed', 'shipping', 'delivered', 'cancelled');
$allowedPayment = array('unpaid', 'paid');

if ($id <= 0 || !in_array($status, $allowedStatus) || !in_array($paymentStatus, $allowedPayment)) {
    json_error('Dữ liệu cập nhật đơn hàng không hợp lệ.', 'VALIDATION_ERROR', 422);
}

$stmt = $pdo->prepare("UPDATE orders SET status = ?, payment_status = ? WHERE id = ?");
$stmt->execute(array($status, $paymentStatus, $id));

if ($stmt->rowCount() === 0) {
    json_error('Không tìm thấy đơn hàng hoặc trạng thái không thay đổi.', 'NOT_FOUND', 404);
}

json_ok(array('id' => $id, 'status' => $status, 'payment_status' => $paymentStatus));