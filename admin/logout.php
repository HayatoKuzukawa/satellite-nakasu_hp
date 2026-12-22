<?php
require dirname(__DIR__) . '/inc/functions.php';
start_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!empty($_SESSION['user'])) write_log('logout', (string)$_SESSION['user']);
    logout_now();
}
redirect(url('admin/login.php'));
