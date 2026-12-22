<?php
/** 自分のパスワードを変える */
require dirname(__DIR__) . '/inc/functions.php';
$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $cur  = (string)($_POST['current'] ?? '');
    $new  = (string)($_POST['new'] ?? '');
    $conf = (string)($_POST['confirm'] ?? '');
    if (!password_verify($cur, $user['hash'])) $errors[] = '今のパスワードが違います';
    $errors = array_merge($errors, password_problems($new, $user['id']));
    if ($new !== $conf) $errors[] = '確認のため2回入れたパスワードが一致しません';
    if (!$errors && password_verify($new, $user['hash'])) $errors[] = '今と同じパスワードにはできません';

    if (!$errors) {
        $ver = update_data('users', function (&$all) use ($user, $new) {
            $u = &$all[$user['id']];
            $u['hash'] = password_hash($new, PASSWORD_DEFAULT);
            $u['pw_ver'] = (int)$u['pw_ver'] + 1;     // ほかの端末でのログインは切れる
            $u['must_change'] = false;
            $u['pw_changed'] = date('Y-m-d H:i:s');
            return $u['pw_ver'];
        });
        session_regenerate_id(true);
        $_SESSION['pw_ver'] = $ver;   // この画面のログインは続ける
        write_log('password', $user['id']);
        flash('パスワードを変えました。次からは新しいパスワードでログインしてください。');
        redirect(url('admin/'));
    }
}

$admin_title   = 'パスワードを変える';
$admin_current = 'password';
$admin_actions = '<button class="a-btn a-btn--primary" type="submit" form="pw-form" data-save>' . ico('save') . '変える</button>';
require dirname(__DIR__) . '/inc/admin_header.php';
?>

<?php if ($user['must_change'] && !$errors): ?>
<p class="a-flash a-flash--info" role="status"><?= ico('info') ?>はじめてのログインか、パスワードが今の決まりに合っていません。使い始める前に、ご自分だけのパスワードに変えてください。</p>
<?php endif; ?>
<?php if ($errors): ?>
<div class="a-flash a-flash--err" role="alert"><?= ico('info') ?>変えられませんでした：<?= h(implode('／', array_unique($errors))) ?></div>
<?php endif; ?>

<form id="pw-form" class="a-panel a-narrow js-dirty" method="post" autocomplete="off">
  <?= csrf_field() ?>
  <p class="a-help" style="margin-top:0">ID：<b><?= h($user['id']) ?></b>（<?= h($user['name']) ?>・<?= h(ROLES[$user['role']]) ?>）</p>
  <label class="a-field a-field--short"><span>今のパスワード</span>
    <input type="password" name="current" autocomplete="current-password" required></label>
  <label class="a-field a-field--short"><span>新しいパスワード</span>
    <input type="password" name="new" class="js-pw" data-id="<?= h($user['id']) ?>" autocomplete="new-password" required minlength="<?= PASSWORD_MIN ?>" maxlength="64"></label>
  <?= pw_rules_html() ?>
  <label class="a-field a-field--short"><span>新しいパスワード（確認のため、もう一度）</span>
    <input type="password" name="confirm" autocomplete="new-password" required></label>
  <label class="a-check"><input type="checkbox" class="js-pw-show"> 入力した文字を表示する</label>
</form>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
