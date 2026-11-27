<?php
require_once __DIR__ . '/../_bootstrap.php';
require_method('POST');
require_csrf();

$body = get_json_body();
$name = trim(isset($body['name']) ? $body['name'] : '');
$email = strtolower(trim(isset($body['email']) ? $body['email'] : ''));
$phone = trim(isset($body['phone']) ? $body['phone'] : '');
$password = isset($body['password']) ? $body['password'] : '';

$errors = array();
if (strlen($name) < 2) $errors['name'] = 'Họ tên phải từ 2 ký tự trở lên.';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Email không hợp lệ.';
if (strlen($phone) < 9) $errors['phone'] = 'Số điện thoại không hợp lệ.';
if (strlen($password) < 6) $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
if (!empty($errors)) {
    json_error('Thông tin đăng ký chưa hợp lệ.', 'VALIDATION_ERROR', 422, $errors);
}

$check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$check->execute(array($email));
if ($check->fetch()) {
    json_error('Email này đã được sử dụng.', 'EMAIL_EXISTS', 409, array('email' => 'Email đã tồn tại.'));
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (name, email, phone, role, password_hash) VALUES (?, ?, ?, 'user', ?)");
$stmt->execute(array($name, $email, $phone, $hash));

$user = array(
    'id' => (int)$pdo->lastInsertId(),
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'role' => 'user',
);
$_SESSION['user'] = $user;

json_ok(array('user' => $user, 'csrf_token' => $_SESSION['csrf_token']), 201);