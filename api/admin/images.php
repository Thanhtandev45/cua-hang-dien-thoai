<?php
require_once __DIR__ . '/../_bootstrap.php';

require_method('GET');
require_admin();

// Thư mục chứa ảnh sản phẩm.
$root = realpath(__DIR__ . '/../../assets/images/catalog');

$allowed = array(
    'jpg', 'jpeg', 'png', 'webp',
    'svg', 'gif', 'avif', 'bmp'
);

$images = array();

if ($root === false || !is_dir($root)) {
    json_ok($images);
}

try {
    $prefix = str_replace('\\', '/', $root) . '/';

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $root,
            FilesystemIterator::SKIP_DOTS
        ),
        RecursiveIteratorIterator::LEAVES_ONLY,
        RecursiveIteratorIterator::CATCH_GET_CHILD
    );

    foreach ($iterator as $file) {

        if (!$file->isFile() || $file->isLink()) {
            continue;
        }

        $ext = strtolower(
            pathinfo($file->getFilename(), PATHINFO_EXTENSION)
        );

        if (!in_array($ext, $allowed, true)) {
            continue;
        }

        $realPath = $file->getRealPath();

        if ($realPath === false) {
            continue;
        }

        $absolute = str_replace('\\', '/', $realPath);

        if (strpos($absolute, $prefix) !== 0) {
            continue;
        }

        $relative = substr($absolute, strlen($prefix));
        $segments = explode('/', $relative);

        $images[] = 'assets/images/catalog/' .
            implode('/', array_map('rawurlencode', $segments));
    }

    natcasesort($images);

    json_ok(array_values($images));

} catch (Exception $e) {

    json_error(
        'Không thể đọc thư mục ảnh sản phẩm.',
        'ASSET_IMAGES_ERROR',
        500
    );
}