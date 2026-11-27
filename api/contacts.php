<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = require_auth();
    if ($user['role'] === 'admin') {
        $stmt = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM contacts WHERE user_id = ? OR email = ? ORDER BY created_at DESC");
        $stmt->execute(array($user['id'], $user['email']));
    }
    json_ok($stmt->fetchAll());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $user = current_user();
    $body = get_json_body();

    $name = trim(isset($body['name']) ? $body['name'] : ($user ? $user['name'] : ''));
    $email = trim(isset($body['email']) ? $body['email'] : ($user ? $user['email'] : ''));
    $phone = trim(isset($body['phone']) ? $body['phone'] : ($user ? $user['phone'] : ''));
    $subject = isset($body['subject']) ? $body['subject'] : 'other';
    $message = trim(isset($body['message']) ? $body['message'] : '');

    if (!$name || !$email || !$message) {
        json_error('Vui lòng điền đầy đủ họ tên, email và nội dung hỗ trợ.', 'VALIDATION_ERROR', 422);
    }

    $allowedSubjects = array('product', 'order', 'warranty', 'other');
    if (!in_array($subject, $allowedSubjects)) $subject = 'other';

    $stmt = $pdo->prepare("INSERT INTO contacts (user_id, name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute(array($user ? $user['id'] : null, $name, $email, $phone, $subject, $message));

    json_ok(array('id' => (int)$pdo->lastInsertId(), 'status' => 'open'), 201);
}

json_error('Phương thức không hỗ trợ.', 'METHOD_NOT_ALLOWED', 405);