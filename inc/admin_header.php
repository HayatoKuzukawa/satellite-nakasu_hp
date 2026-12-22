<?php
/**
 * 管理画面の共通ヘッダー
 * 読み込む前に $admin_title, $admin_current, $admin_actions（右上に置くボタンのHTML）を決めておく
 */
$admin_actions = $admin_actions ?? '';
$menu = [
    'dashboard' => ['ホーム', 'admin/', 'home'],
    'news'      => ['お知らせ', 'admin/news.php', 'news'],
    'slides'    => ['トップのスライド', 'admin/slides.php', 'image'],
    'schedule'  => ['開催スケジュール', 'admin/schedule.php', 'calendar'],
];
$me = current_user();
if ($me && $me['role'] === 'admin') {
    $menu['users'] = ['ID の管理', 'admin/users.php', 'users'];
    $menu['logs']  = ['ログイン記録', 'admin/logs.php', 'list'];
}
if ($me && $me['must_change']) $menu = [];   // パスワードを変えるまではほかの画面に行かせない
$fl = flash();
?><!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($admin_title) ?>｜管理画面｜<?= h(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= h(url('assets/css/admin.css')) ?>?v=<?= filemtime(ROOT_DIR . '/assets/css/admin.css') ?>">
</head>
<body>
<header class="a-bar">
  <a class="a-bar__brand" href="<?= h(url('admin/')) ?>">サテライト中洲<small>管理画面</small></a>
  <nav class="a-bar__nav">
    <?php foreach ($menu as $key => [$label, $href, $icon]): ?>
    <a href="<?= h(url($href)) ?>"<?= $admin_current === $key ? ' aria-current="page"' : '' ?>><?= ico($icon) ?><span><?= h($label) ?></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="a-bar__side">
    <a href="<?= h(url('')) ?>" target="_blank" rel="noopener"><?= ico('external') ?><span>サイトを見る</span></a>
    <?php if ($me): ?><a href="<?= h(url('admin/password.php')) ?>"<?= $admin_current === 'password' ? ' aria-current="page"' : '' ?> title="パスワードを変える"><?= ico('user') ?><span><?= h($me['name']) ?></span></a><?php endif; ?>
    <form method="post" action="<?= h(url('admin/logout.php')) ?>"><?= csrf_field() ?><button type="submit"><?= ico('logout') ?><span>ログアウト</span></button></form>
  </div>
</header>

<div class="a-head">
  <h1><?= h($admin_title) ?></h1>
  <div class="a-head__actions"><?= $admin_actions ?></div>
</div>

<main class="a-main">
<?php if ($fl): ?>
<p class="a-flash a-flash--<?= h($fl[0]) ?>" role="status"><?= ico($fl[0] === 'ok' ? 'check' : 'info') ?><?= h($fl[1]) ?></p>
<?php endif; ?>
