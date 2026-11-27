<?php
require_once __DIR__ . '/_bootstrap.php';

require_method('GET');

function post_field($row, $keys, $default = '') {
    foreach ($keys as $key) {
        if (
            isset($row[$key]) &&
            is_scalar($row[$key]) &&
            trim((string)$row[$key]) !== ''
        ) {
            return trim((string)$row[$key]);
        }
    }

    return $default;
}

function post_plain_text($value) {
    return trim(html_entity_decode(
        strip_tags((string)$value),
        ENT_QUOTES,
        'UTF-8'
    ));
}

function post_public($row) {
    if (array_key_exists('status', $row)) {
        $status = strtolower(trim((string)$row['status']));

        if (!in_array($status, array(
            'published', 'active', 'public', '1'
        ), true)) {
            return false;
        }
    }

    foreach (array(
        'is_published', 'published', 'is_active'
    ) as $key) {
        if (
            array_key_exists($key, $row) &&
            !in_array(
                strtolower(trim((string)$row[$key])),
                array('1', 'true', 'yes'),
                true
            )
        ) {
            return false;
        }
    }

    if (array_key_exists('published_at', $row)) {
        $date = trim((string)$row['published_at']);

        if (
            $date === '' ||
            strtotime($date) === false ||
            strtotime($date) > time()
        ) {
            return false;
        }
    }

    return true;
}

function post_normalize($row) {
    $rawContent = post_field($row, array(
        'content', 'body', 'description', 'content_html'
    ));

    $decoded = json_decode($rawContent, true);
    $paragraphs = array();

    if (is_array($decoded)) {
        foreach ($decoded as $part) {
            if (is_string($part)) {
                $text = post_plain_text($part);
            } elseif (
                is_array($part) &&
                isset($part['text']) &&
                is_string($part['text'])
            ) {
                $text = post_plain_text($part['text']);
            } else {
                continue;
            }

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }
    } else {
        $text = preg_replace(
            '~</(?:p|div|li|h[1-6])>|<br\s*/?>~i',
            "\n",
            $rawContent
        );

        foreach (preg_split('/\r\n|\n|\r/', $text) as $part) {
            $text = post_plain_text($part);

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }
    }

    $excerpt = post_plain_text(post_field($row, array(
        'excerpt', 'summary', 'description'
    )));

    if ($excerpt === '' && count($paragraphs)) {
        $excerpt = $paragraphs[0];

        if (
            function_exists('mb_substr') &&
            mb_strlen($excerpt, 'UTF-8') > 220
        ) {
            $excerpt = mb_substr(
                $excerpt, 0, 217, 'UTF-8'
            ) . '...';
        }
    }

    $date = post_field($row, array(
        'published_at', 'created_at', 'publish_date', 'date'
    ));

    $ts = $date === '' ? false : strtotime($date);

    return array(
        'id' => (int)$row['id'],

        'slug' => post_field(
            $row, array('slug'), (string)$row['id']
        ),

        'title' => post_plain_text($row['title']),

        'excerpt' => $excerpt,

        'category' => post_plain_text(post_field(
            $row,
            array('category', 'category_name'),
            'Góc công nghệ'
        )),

        'image' => post_field(
            $row,
            array('image', 'thumbnail', 'cover_image', 'image_url'),
            'assets/images/editorial-guide.svg'
        ),

        'published_at' => $ts === false ? '' : date('c', $ts),

        'content' => $paragraphs,

        '_sort' => $ts === false ? 0 : $ts
    );
}

// Bài viết mặc định khi cơ sở dữ liệu chưa có bài viết.
function nova_default_posts() {
    return array(
        array(
            'id' => 'nova-guide-storage',
            'slug' => 'chon-dung-luong-dien-thoai',
            'title' => '128GB hay 256GB: chọn dung lượng nào?',
            'excerpt' => 'Chọn bộ nhớ phù hợp với nhu cầu sử dụng điện thoại của bạn.',
            'category' => 'Tư vấn',
            'image' => 'assets/images/editorial-guide.svg',
            'published_at' => '2026-11-26',
            'content' => array(
                'Trước khi mua điện thoại mới, hãy kiểm tra dung lượng đang sử dụng trên điện thoại hiện tại.',
                'Nếu thường xuyên quay video hoặc tải trò chơi dung lượng lớn, bạn nên cân nhắc phiên bản có bộ nhớ lớn hơn.',
                'Nếu chủ yếu nhắn tin, xem web và gọi điện, bạn có thể ưu tiên ngân sách cho màn hình hoặc camera.',
                'Hãy so sánh giá giữa các phiên bản để lựa chọn phù hợp nhất.'
            )
        ),

        array(
            'id' => 'nova-guide-camera',
            'slug' => 'chup-anh-dep-bang-dien-thoai',
            'title' => '5 mẹo chụp ảnh đẹp bằng điện thoại',
            'excerpt' => 'Khám phá cách tận dụng camera để lưu giữ những khoảnh khắc đáng nhớ.',
            'category' => 'Mẹo hay',
            'image' => 'assets/images/editorial-camera.svg',
            'published_at' => '2026-11-25',
            'content' => array(
                '1. Lau sạch ống kính trước khi chụp.',
                '2. Tận dụng ánh sáng tự nhiên.',
                '3. Chạm vào chủ thể để lấy nét.',
                '4. Giữ điện thoại ổn định và sử dụng đường lưới bố cục.',
                '5. Thử nhiều góc chụp khác nhau.'
            )
        ),

        array(
            'id' => 'nova-guide-battery',
            'slug' => 'su-dung-pin-dien-thoai-hop-ly',
            'title' => 'Mẹo sử dụng pin điện thoại hiệu quả',
            'excerpt' => 'Những thói quen đơn giản giúp hạn chế nóng máy và sử dụng pin hợp lý.',
            'category' => 'Mẹo hay',
            'image' => 'assets/images/editorial-battery.svg',
            'published_at' => '2026-11-24',
            'content' => array(
                'Sử dụng bộ sạc và cáp phù hợp với hướng dẫn của nhà sản xuất.',
                'Hạn chế để điện thoại ở nơi có nhiệt độ cao.',
                'Kiểm tra các ứng dụng tiêu thụ nhiều pin và điều chỉnh độ sáng phù hợp.',
                'Nếu pin bị phồng hoặc nóng bất thường, hãy ngừng sử dụng và liên hệ cơ sở bảo hành.'
            )
        )
    );
}

try {
    $stmt = $pdo->query("SELECT * FROM posts");

    $posts = array();

    foreach ($stmt->fetchAll() as $row) {
        if (
            !isset($row['id'], $row['title']) ||
            !post_public($row)
        ) {
            continue;
        }

        $posts[] = post_normalize($row);
    }

    usort($posts, function ($a, $b) {
        if ($a['_sort'] === $b['_sort']) {
            return $b['id'] <=> $a['id'];
        }

        return $b['_sort'] <=> $a['_sort'];
    });

    foreach ($posts as &$post) {
        unset($post['_sort']);
    }

    unset($post);

    $defaultPosts = nova_default_posts();

    if (empty($posts)) {
        $posts = $defaultPosts;
    }

    // Chi tiết bài viết
    if (isset($_GET['id'])) {
        if (!is_string($_GET['id'])) {
            json_error(
                'ID bài viết không hợp lệ.',
                'VALIDATION_ERROR',
                400
            );
        }

        $id = trim($_GET['id']);

        foreach (array_merge($posts, $defaultPosts) as $post) {
            if (
                (string)$post['id'] === $id ||
                $post['slug'] === $id
            ) {
                json_ok($post);
            }
        }

        json_error(
            'Không tìm thấy bài viết.',
            'NOT_FOUND',
            404
        );
    }

    // Tìm kiếm và lọc bài viết
    $q = isset($_GET['q']) && is_string($_GET['q'])
        ? trim($_GET['q']) : '';

    $category = isset($_GET['category']) &&
        is_string($_GET['category'])
        ? trim($_GET['category']) : '';

    $filtered = array();

    foreach ($posts as $post) {
        $haystack = $post['title'] . ' ' . $post['excerpt'];

        $match = $q === '' || (
            function_exists('mb_stripos')
                ? mb_stripos($haystack, $q, 0, 'UTF-8') !== false
                : stripos($haystack, $q) !== false
        );

        if (
            !$match ||
            ($category !== '' && $post['category'] !== $category)
        ) {
            continue;
        }

        unset($post['content']);

        $filtered[] = $post;
    }

    // Phân trang
    $perPage = isset($_GET['per_page']) &&
        is_scalar($_GET['per_page'])
        ? max(1, min(50, (int)$_GET['per_page']))
        : 6;

    $total = count($filtered);

    $totalPages = max(
        1,
        (int)ceil($total / $perPage)
    );

    $page = isset($_GET['page']) &&
        is_scalar($_GET['page'])
        ? max(1, min($totalPages, (int)$_GET['page']))
        : 1;

    json_ok(array(
        'items' => array_slice(
            $filtered,
            ($page - 1) * $perPage,
            $perPage
        ),

        'pagination' => array(
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages
        )
    ));

} catch (Exception $e) {
    error_log('NOVA posts API: ' . $e->getCode());

    json_error(
        'Không thể đọc dữ liệu bài viết từ bảng posts.',
        'POSTS_DB_ERROR',
        500
    );
}