<?php
require_once __DIR__ . '/../_bootstrap.php';
require_method('POST');
require_csrf();

$_SESSION = array();
session_regenerate_id(true);
$_SESSION['csrf_token'] = md5(uniqid(mt_rand(), true));

json_ok(array(
    'logged_out' => true,
    'csrf_token' => $_SESSION['csrf_token'],
));