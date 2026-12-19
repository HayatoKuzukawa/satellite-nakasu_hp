<?php
require dirname(__DIR__) . '/inc/functions.php';
start_session();

if (!empty($_SESSION['user'])) redirect(url('admin/'));

$ip    = $_SERVER['REMOTE_ADDR'] ?? '';
$error = '';
$lock  = login_locked($ip);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$lock) {
    check_csrf();
    $id = trim((string)($_POST['id'] ?? ''));
    $pw = (string)($_POST['password'] ?? '');
    $hash = ADMIN_USERS[$id] ?? null;
    if ($hash && password_verify($pw, $hash)) {
        login_clear($ip);
        session_regenerate_id(true);
        $_SESSION['user'] = $id;
        $_SESSION['last'] = time();
        redirect(url('admin/'));
    }
    usleep(500000);
    login_fail($ip);
    $lock  = login_locked($ip);
    $error = 'IDかパスワードが違います。';
}
?><!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>ログイン｜管理画面｜<?= h(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= h(url('assets/css/admin.css')) ?>?v=1">
</head>
<body class="a-login">
<form class="a-login__box" method="post">
  <img src="<?= h(legacy('2024/02/Logo.svg')) ?>" alt="サテライト中洲" width="240">
  <h1>管理画面</h1>
  <?php if (isset($_GET['timeout'])): ?><p class="a-flash a-flash--info"><?= ico('info') ?>しばらく操作がなかったため、ログアウトしました。</p><?php endif; ?>
  <?php if ($lock): ?>
  <p class="a-flash a-flash--err"><?= ico('info') ?>ログインに続けて失敗したため、あと<?= $lock ?>分ほどお待ちください。</p>
  <?php elseif ($error): ?>
  <p class="a-flash a-flash--err"><?= ico('info') ?><?= h($error) ?></p>
  <?php endif; ?>
  <?= csrf_field() ?>
  <label class="a-field"><span>ID</span><input type="text" name="id" autocomplete="username" required autofocus value="<?= h($_POST['id'] ?? '') ?>"></label>
  <label class="a-field"><span>パスワード</span><input type="password" name="password" autocomplete="current-password" required></label>
  <button class="a-btn a-btn--primary a-btn--wide" type="submit"<?= $lock ? ' disabled' : '' ?>>ログイン</button>
  <p class="a-login__back"><a href="<?= h(url('')) ?>">サイトへ戻る</a></p>
</form>
</body>
</html>
