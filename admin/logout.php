<?php
require dirname(__DIR__) . '/inc/functions.php';
start_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION = [];
    session_destroy();
}
redirect(url('admin/login.php'));
