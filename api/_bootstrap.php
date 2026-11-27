<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));
}

$dbHost = '127.0.0.1';
$dbName = 'nova_mobile';
$dbUser = 'root';
$dbPass = 'vertrigo';

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        )
    );
} catch (PDOException $e) {
    json_error('Không thể kết nối cơ sở dữ liệu.', 'DB_ERROR', 500);
}

function json_ok($data, $status = 200) {
    http_response_code($status);
    echo json_encode(array('success' => true, 'data' => $data), JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error($message, $code = 'REQUEST_FAILED', $status = 400, $fields = array()) {
    http_response_code($status);
    $err = array('code' => $code, 'message' => $message);
    if (!empty($fields)) {
        $err['fields'] = $fields;
    }
    echo json_encode(array('success' => false, 'error' => $err), JSON_UNESCAPED_UNICODE);
    exit;
}

function get_json_body() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ? $raw : '{}', true);
    if (!is_array($data)) {
        json_error('Dữ liệu JSON không hợp lệ.', 'INVALID_JSON', 400);
    }
    return $data;
}

function require_method($method) {
    if ($_SERVER['REQUEST_METHOD'] !== strtoupper($method)) {
        json_error('Phương thức HTTP không được hỗ trợ.', 'METHOD_NOT_ALLOWED', 405);
    }
}

function require_csrf() {
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    $sessionToken = isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';
    if (!$token || $token !== $sessionToken) {
        json_error('Phiên bảo mật không hợp lệ. Vui lòng tải lại trang.', 'CSRF_INVALID', 403);
    }
}

function current_user() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_auth() {
    $user = current_user();
    if (!$user) {
        json_error('Vui lòng đăng nhập để thực hiện chức năng này.', 'UNAUTHORIZED', 401);
    }
    return $user;
}

function require_admin() {
    $user = require_auth();
    if (!isset($user['role']) || $user['role'] !== 'admin') {
        json_error('Bạn không có quyền quản trị để thực hiện thao tác này.', 'FORBIDDEN', 403);
    }
    return $user;
}