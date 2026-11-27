<?php
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->query("SELECT id, name, email, phone, role, created_at FROM users ORDER BY id DESC");
    json_ok($stmt->fetchAll());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $body = get_json_body();
    $name = trim(isset($body['name']) ? $body['name'] : '');
    $email = strtolower(trim(isset($body['email']) ? $body['email'] : ''));
    $phone = trim(isset($body['phone']) ? $body['phone'] : '');
    $password = isset($body['password']) ? $body['password'] : '';
    $role = (isset($body['role']) && $body['role'] === 'admin') ? 'admin' : 'user';

    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        json_error('Vui lòng nhập đầy đủ tên, email hợp lệ và mật khẩu từ 6 ký tự.', 'VALIDATION_ERROR', 422);
    }

    $check = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $check->execute(array($email));
    if ($check->fetch()) {
        json_error('Email đã tồn tại trong hệ thống.', 'EMAIL_EXISTS', 409);
    }

    $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, role, password_hash) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(array($name, $email, $phone, $role, password_hash($password, PASSWORD_DEFAULT)));

    json_ok(array('id' => (int)$pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => $role), 201);
}

json_error('Phương thức không hỗ trợ.', 'METHOD_NOT_ALLOWED', 405);