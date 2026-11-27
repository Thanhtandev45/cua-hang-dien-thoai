<?php
require_once __DIR__ . '/../_bootstrap.php';
require_admin();
require_csrf();

$body = get_json_body();
$action = isset($body['action']) ? $body['action'] : 'create';

// XÓA SẢN PHẨM
if ($action === 'delete' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $id = isset($body['id']) ? (int)$body['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
    if ($id <= 0) json_error('Thiếu ID sản phẩm cần xóa.', 'VALIDATION_ERROR', 422);

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute(array($id));
    if ($stmt->rowCount() === 0) json_error('Không tìm thấy sản phẩm.', 'NOT_FOUND', 404);

    json_ok(array('deleted_id' => $id));
}

// THÊM SẢN PHẨM MỚI (Kèm 1 phiên bản mặc định)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brandId = (int)(isset($body['brand_id']) ? $body['brand_id'] : 1);
    $name = trim(isset($body['name']) ? $body['name'] : '');
    $slug = trim(isset($body['slug']) ? $body['slug'] : strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name)) . '-' . time());
    $summary = trim(isset($body['summary']) ? $body['summary'] : '');
    $description = trim(isset($body['description']) ? $body['description'] : '');
    $image = trim(isset($body['image']) ? $body['image'] : 'assets/images/apple-titanium.svg');
    $price = (int)(isset($body['price']) ? $body['price'] : 0);
    $originalPrice = (int)(isset($body['original_price']) ? $body['original_price'] : $price);
    $color = trim(isset($body['color']) ? $body['color'] : 'Đen');
    $storage = trim(isset($body['storage']) ? $body['storage'] : '256GB');
    $stock = (int)(isset($body['stock']) ? $body['stock'] : 10);

    if (!$name || $price <= 0) {
        json_error('Tên sản phẩm và giá bán (> 0) là bắt buộc.', 'VALIDATION_ERROR', 422);
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO products (brand_id, slug, name, summary, description, images, specs, featured, is_new)
                               VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1)");
        $stmt->execute(array(
            $brandId, $slug, $name, $summary, $description,
            json_encode(array($image)),
            json_encode(isset($body['specs']) && is_array($body['specs']) ? $body['specs'] : array())
        ));
        $productId = (int)$pdo->lastInsertId();

        $vStmt = $pdo->prepare("INSERT INTO product_variants (product_id, color, color_hex, storage, price, original_price, stock, image)
                                VALUES (?, ?, '#333333', ?, ?, ?, ?, ?)");
        $vStmt->execute(array($productId, $color, $storage, $price, $originalPrice, $stock, $image));

        $pdo->commit();
        json_ok(array('id' => $productId, 'slug' => $slug, 'name' => $name), 201);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_error('Không thể thêm sản phẩm: ' . $e->getMessage(), 'DB_ERROR', 500);
    }
}

json_error('Phương thức không hỗ trợ.', 'METHOD_NOT_ALLOWED', 405);