<?php
require_once __DIR__ . '/_bootstrap.php';

$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$perPage = max(1, min(50, (int)(isset($_GET['per_page']) ? $_GET['per_page'] : 12)));
$where = array('1=1');
$bindValues = array();

if (!empty($_GET['q'])) {
    $where[] = 'p.name LIKE ?';
    $bindValues[] = '%' . trim($_GET['q']) . '%';
}
if (!empty($_GET['brand'])) {
    $slugs = array_filter(explode(',', $_GET['brand']));
    if (!empty($slugs)) {
        $in = implode(',', array_fill(0, count($slugs), '?'));
        $where[] = "b.slug IN ($in)";
        foreach ($slugs as $s) {
            $bindValues[] = $s;
        }
    }
}
if (!empty($_GET['featured'])) {
    $where[] = 'p.featured = 1';
}
if (!empty($_GET['is_new'])) {
    $where[] = 'p.is_new = 1';
}

$sql = "SELECT p.*, b.name AS brand_name, b.slug AS brand_slug
        FROM products p JOIN brands b ON p.brand_id = b.id
        WHERE " . implode(' AND ', $where) . " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($bindValues);
$rows = $stmt->fetchAll();

$total = count($rows);
$totalPages = max(1, (int)ceil($total / $perPage));
$sliced = array_slice($rows, ($page - 1) * $perPage, $perPage);

$items = array();
$vStmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ?");

foreach ($sliced as $r) {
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

    $items[] = array(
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
    );
}

json_ok(array(
    'items' => $items,
    'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => $totalPages),
));