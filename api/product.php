<?php
require_once __DIR__ . '/_bootstrap.php';

$id = isset($_GET['id']) ? $_GET['id'] : '';
if (!$id) {
    json_error('Thiếu mã sản phẩm.', 'VALIDATION_ERROR', 422);
}

$stmt = $pdo->prepare("SELECT p.*, b.name AS brand_name, b.slug AS brand_slug
                       FROM products p JOIN brands b ON p.brand_id = b.id
                       WHERE p.id = ? OR p.slug = ? LIMIT 1");
$stmt->execute(array($id, $id));
$r = $stmt->fetch();
if (!$r) {
    json_error('Không tìm thấy sản phẩm.', 'NOT_FOUND', 404);
}

$vStmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ?");
$vStmt->execute(array($r['id']));
$vRows = $vStmt->fetchAll();
$variants = array();
foreach ($vRows as $v) {
    $variants[] = array(
        'id' => (int)$v['id'],
        'color' => $v['color'],
        'color_hex' => $v['color_hex'],
        'storage' => $v['storage'],
        'price' => (int)$v['price'],
        'original_price' => (int)$v['original_price'],
        'stock' => (int)$v['stock'],
        'image' => $v['image'],
    );
}

json_ok(array(
    'id' => (int)$r['id'],
    'slug' => $r['slug'],
    'name' => $r['name'],
    'brand' => array('id' => (int)$r['brand_id'], 'name' => $r['brand_name'], 'slug' => $r['brand_slug']),
    'summary' => $r['summary'],
    'description' => $r['description'],
    'images' => json_decode($r['images'] ? $r['images'] : '[]', true),
    'specs' => json_decode($r['specs'] ? $r['specs'] : '{}', true),
    'featured' => (bool)$r['featured'],
    'is_new' => (bool)$r['is_new'],
    'created_at' => date('c', strtotime($r['created_at'])),
    'variants' => $variants,
));