<?php
require_once __DIR__ . '/../_bootstrap.php';
require_method('POST');
require_csrf();

$body = get_json_body();
$email = strtolower(trim(isset($body['email']) ? $body['email'] : ''));
$password = isset($body['password']) ? $body['password'] : '';

if (!$email || !$password) {
    json_error('Vui lòng nhập đầy đủ email và mật khẩu.', 'VALIDATION_ERROR', 422);
}

$stmt = $pdo->prepare("SELECT id, name, email, phone, role, password_hash FROM users WHERE email = ? LIMIT 1");
$stmt->execute(array($email));
$row = $stmt->fetch();

if (!$row || !password_verify($password, $row['password_hash'])) {
    json_error('Email hoặc mật khẩu không chính xác.', 'INVALID_CREDENTIALS', 401);
}

session_regenerate_id(true);
$_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));

$user = array(
    'id' => (int)$row['id'],
    'name' => $row['name'],
    'email' => $row['email'],
    'phone' => $row['phone'],
    'role' => !empty($row['role']) ? $row['role'] : 'user',
);
$_SESSION['user'] = $user;

json_ok(array(
    'user' => $user,
    'csrf_token' => $_SESSION['csrf_token'],
));