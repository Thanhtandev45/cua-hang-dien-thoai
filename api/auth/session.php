<?php
require_once __DIR__ . '/../_bootstrap.php';
header('Cache-Control: no-store, no-cache, must-revalidate');

json_ok(array(
    'user' => isset($_SESSION['user']) ? $_SESSION['user'] : null,
    'csrf_token' => $_SESSION['csrf_token'],
));