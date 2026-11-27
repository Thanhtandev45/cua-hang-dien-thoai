<?php
require_once __DIR__ . '/../_bootstrap.php';
require_method('POST');
require_csrf();
$user = require_auth();

$body = get_json_body();
$name = trim(isset($body['name']) ? $body['name'] : $user['name']);
$phone = trim(isset($body['phone']) ? $body['phone'] : $user['phone']);
$newPassword = isset($body['new_password']) ? $body['new_password'] : '';

if (strlen($name) < 2) json_error('Họ tên phải từ 2 ký tự.', 'VALIDATION_ERROR', 422);
if (strlen($phone) < 9) json_error('Số điện thoại không hợp lệ.', 'VALIDATION_ERROR', 422);

if ($newPassword !== '') {
    if (strlen($newPassword) < 6) json_error('Mật khẩu mới tối thiểu 6 ký tự.', 'VALIDATION_ERROR', 422);
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password_hash = ? WHERE id = ?");
    $stmt->execute(array($name, $phone, $hash, $user['id']));
} else {
    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
    $stmt->execute(array($name, $phone, $user['id']));
}

$_SESSION['user']['name'] = $name;
$_SESSION['user']['phone'] = $phone;

json_ok(array('user' => $_SESSION['user']));