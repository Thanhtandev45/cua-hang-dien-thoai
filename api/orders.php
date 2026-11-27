<?php
require_once __DIR__ . '/_bootstrap.php';

if (isset($_GET['check_file'])) {
    require_auth();

    json_ok(array(
        'directory' => __DIR__,
        'order_exists' => is_file(__DIR__ . '/order.php')
    ));
}

// 1. XEM DANH SÁCH ĐƠN HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = require_auth();

    if ($user['role'] === 'admin') {
        $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute(array($user['id']));
    }
    $orders = $stmt->fetchAll();

    $itemStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $result = array();
    foreach ($orders as $o) {
        $itemStmt->execute(array($o['id']));
        $items = $itemStmt->fetchAll();
        $o['id'] = (int)$o['id'];
        $o['user_id'] = (int)$o['user_id'];
        $o['total'] = (int)$o['total'];
        $o['items'] = $items;
        $result[] = $o;
    }

    json_ok($result);
}

// 2. THANH TOÁN / TẠO ĐƠN HÀNG MỚI

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $user = require_auth();
    $body = get_json_body();
    

    $shipping = isset($body['shipping']) && is_array($body['shipping'])
        ? $body['shipping'] : array();

    $shippingName = trim($body['shipping_name'] ?? $shipping['name'] ?? $user['name'] ?? '');

    $shippingPhone = trim($body['shipping_phone'] ?? $shipping['phone'] ?? $user['phone'] ?? '');

    $shippingAddress = trim($body['shipping_address'] ?? $shipping['address'] ?? '');

    $shippingNote = trim($body['shipping_note'] ?? $shipping['note'] ?? '');

    $paymentMethod = (isset($body['payment_method']) && $body['payment_method'] === 'bank_transfer')
        ? 'bank_transfer' : 'cod';

    $cartItems = isset($body['items']) && is_array($body['items'])
        ? $body['items'] : array();

$missing = array();

if (!$shippingName) {
    $missing[] = 'shipping_name';
}

if (!$shippingPhone) {
    $missing[] = 'shipping_phone';
}

if (!$shippingAddress) {
    $missing[] = 'shipping_address';
}

if (!empty($missing)) {
    json_error(
        'Thiếu dữ liệu: ' . implode(', ', $missing),
        'VALIDATION_ERROR',
        422
    );
}

    if (empty($cartItems)) {
        json_error('Giỏ hàng đang trống.', 'EMPTY_CART', 422);
    }

    $pdo->beginTransaction();
    try {
        $total = 0;
        $preparedItems = array();

        $vStmt = $pdo->prepare("
            SELECT pv.*, p.name AS product_name
            FROM product_variants pv
            JOIN products p ON pv.product_id = p.id
            WHERE pv.id = ? FOR UPDATE
        ");

        foreach ($cartItems as $ci) {
            $variantId = isset($ci['variant_id']) ? (int)$ci['variant_id'] : 0;
            $qty = isset($ci['quantity']) ? (int)$ci['quantity'] : 0;
            if ($variantId <= 0 || $qty <= 0) {
                throw new Exception('Dữ liệu sản phẩm trong giỏ không hợp lệ.');
            }

            $vStmt->execute(array($variantId));
            $variant = $vStmt->fetch();
            if (!$variant) {
                throw new Exception('Sản phẩm không tồn tại.');
            }
            if ((int)$variant['stock'] < $qty) {
                throw new Exception('Sản phẩm "' . $variant['product_name'] . '" chỉ còn ' . $variant['stock'] . ' máy.');
            }

            $unitPrice = (int)$variant['price'];
            $total += $unitPrice * $qty;
            $preparedItems[] = array(
                'variant_id' => $variantId,
                'product_name' => $variant['product_name'],
                'color' => $variant['color'],
                'storage' => $variant['storage'],
                'quantity' => $qty,
                'unit_price' => $unitPrice,
            );
        }

        // Tạo mã đơn hàng ngẫu nhiên: NV-YYYYMMDD-XXXX
        $orderCode = 'NV-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 4));

        $orderStmt = $pdo->prepare("
            INSERT INTO orders (user_id, code, status, total, payment_method, payment_status, shipping_name, shipping_phone, shipping_address, shipping_note)
            VALUES (?, ?, 'pending', ?, ?, 'unpaid', ?, ?, ?, ?)
        ");
        $orderStmt->execute(array(
            $user['id'], $orderCode, $total, $paymentMethod,
            $shippingName, $shippingPhone, $shippingAddress, $shippingNote
        ));
        $orderId = (int)$pdo->lastInsertId();

        $insertItem = $pdo->prepare("
            INSERT INTO order_items (order_id, variant_id, product_name, color, storage, quantity, unit_price)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $deductStock = $pdo->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ?");

        foreach ($preparedItems as $item) {
            $insertItem->execute(array(
                $orderId, $item['variant_id'], $item['product_name'],
                $item['color'], $item['storage'], $item['quantity'], $item['unit_price']
            ));
            $deductStock->execute(array($item['quantity'], $item['variant_id']));
        }

        $pdo->commit();
        json_ok(array(
            'id' => $orderId,
            'code' => $orderCode,
            'total' => $total,
            'payment_method' => $paymentMethod,
            'payment_status' => 'unpaid',
            'status' => 'pending'
        ), 201);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_error($e->getMessage(), 'ORDER_FAILED', 400);
    }
}

json_error('Phương thức không hỗ trợ.', 'METHOD_NOT_ALLOWED', 405);