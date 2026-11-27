<?php
require_once __DIR__ . '/../_bootstrap.php';
require_method('POST');
require_admin();
require_csrf();

$body = get_json_body();
$id = isset($body['id']) ? (int)$body['id'] : 0;
$reply = trim(isset($body['admin_reply']) ? $body['admin_reply'] : '');

if ($id <= 0 || !$reply) {
    json_error('Thiếu mã yêu cầu hoặc nội dung hồi đáp.', 'VALIDATION_ERROR', 422);
}

$stmt = $pdo->prepare("UPDATE contacts SET admin_reply = ?, status = 'replied', replied_at = NOW() WHERE id = ?");
$stmt->execute(array($reply, $id));

if ($stmt->rowCount() === 0) {
    json_error('Không tìm thấy yêu cầu hỗ trợ.', 'NOT_FOUND', 404);
}

json_ok(array('id' => $id, 'status' => 'replied', 'admin_reply' => $reply));