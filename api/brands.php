<?php
require_once __DIR__ . '/_bootstrap.php';

$stmt = $pdo->query("SELECT id, name, slug FROM brands ORDER BY name ASC");
$rows = $stmt->fetchAll();
$brands = array();
foreach ($rows as $b) {
    $brands[] = array(
        'id' => (int)$b['id'],
        'name' => $b['name'],
        'slug' => $b['slug']
    );
}
json_ok($brands);