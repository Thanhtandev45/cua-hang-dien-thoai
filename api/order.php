
<?php
require_once __DIR__ . '/_bootstrap.php';

require_method('GET');
$user = require_auth();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    json_error('Mã đơn hàng không hợp lệ.', 'VALIDATION_ERROR', 400);
}

// Admin được xem mọi đơn hàng.
// Khách hàng chỉ được xem đơn hàng của mình.
if ($user['role'] === 'admin') {
    $stmt = $pdo->prepare(
        "SELECT * FROM orders WHERE id = ?"
    );
    $stmt->execute(array($id));
} else {
    $stmt = $pdo->prepare(
        "SELECT * FROM orders WHERE id = ? AND user_id = ?"
    );
    $stmt->execute(array($id, $user['id']));
}

$order = $stmt->fetch();

if (!$order) {
    json_error(
        'Không tìm thấy đơn hàng.',
        'NOT_FOUND',
        404
    );
}

// Lấy danh sách sản phẩm trong đơn hàng.
$stmt = $pdo->prepare(
    "SELECT * FROM order_items WHERE order_id = ?"
);

$stmt->execute(array($id));
$items = $stmt->fetchAll();

foreach ($items as &$item) {
    $item['quantity'] = (int)$item['quantity'];
    $item['unit_price'] = (int)$item['unit_price'];
}
unset($item);

$order['id'] = (int)$order['id'];
$order['user_id'] = (int)$order['user_id'];
$order['total'] = (int)$order['total'];
$order['items'] = $items;

json_ok($order);
