<?php
/**
 * 公開ページ共通のヘッダー
 * 読み込む前に $page_title（無ければサイト名だけ）, $page_desc, $current を決めておく
 */
$page_title = $page_title ?? '';
$page_desc  = $page_desc ?? 'サテライト中洲は福岡市博多区中洲のゲイツビル3Fにある、けいりん・オートレースの場外車券売場です。同じフロアに地方競馬のBAOO博多、ポーカーのm HOLD\'EM 中洲もございます。';
$current    = $current ?? '';
$full_title = $page_title ? $page_title . '｜' . SITE_NAME : SITE_NAME . '｜けいりん・オートレース場外車券売場（福岡・中洲）';
$og_image   = $og_image ?? legacy('2024/02/Logo.svg');

// アイコンは今のサイトと同じ画像（[画像, 幅, 高さ]）
$nav = [
    'home'      => ['HOME', 'ホーム', url(''), ['2024/02/icon_home.svg', 38, 35], false],
    'satellite' => ['サテライト中洲', 'けいりん・オートレース', url('satellite.php'), ['2024/03/img-2-child.png', 74, 43], false],
    'baoo'      => ['BAOO博多', '地方競馬', 'https://www.baoo.jp/hakata', ['2024/03/img-animal2.png', 42, 52], true],
    'mholdem'   => ["m HOLD'EM 中洲", 'ポーカー', 'https://mpj-portal.jp/official/nakasu/', ['2025/07/icon_mHOLDEM.svg', 42, 52], true],
    'news'      => ['NEWS', 'お知らせ', url('news/'), ['2024/02/icon_message.svg', 45, 34], false],
    'access'    => ['ACCESS', 'アクセス', url('access.php'), ['2024/02/icon_location.svg', 45, 50], false],
];
?><!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($full_title) ?></title>
<meta name="description" content="<?= h($page_desc) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= h(SITE_NAME) ?>">
<meta property="og:title" content="<?= h($full_title) ?>">
<meta property="og:description" content="<?= h($page_desc) ?>">
<meta property="og:image" content="<?= h($og_image) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= h(legacy('2024/02/cropped-icon_banner-1-32x32.png')) ?>" sizes="32x32">
<link rel="apple-touch-icon" href="<?= h(legacy('2024/02/cropped-icon_banner-1-180x180.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800&family=Noto+Sans+JP:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>?v=<?= filemtime(ROOT_DIR . '/assets/css/style.css') ?>">
<?= $head_extra ?? '' ?>
</head>
<body class="page-<?= h($current ?: 'other') ?>">
<a class="skip" href="#main">本文へ移動</a>

<header class="site-header">
  <div class="site-header__inner">
    <a class="site-logo" href="<?= h(url('')) ?>">
      <img src="<?= h(legacy('2024/02/Logo.svg')) ?>" alt="サテライト中洲" width="332" height="49">
    </a>
    <p class="site-header__sub">(けいりん・オートレース) BAOO博多・m HOLD'EM 中洲</p>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="gnav">
      <span class="menu-btn__open"><?= ico('menu') ?></span>
      <span class="menu-btn__close"><?= ico('close') ?></span>
      <span class="sr">メニュー</span>
    </button>
  </div>
  <nav class="gnav" id="gnav" aria-label="メインメニュー">
    <ul>
      <?php foreach ($nav as $key => [$en, $ja, $href, $icon, $ext]): ?>
      <li>
        <a href="<?= h($href) ?>"<?= $key === $current ? ' aria-current="page"' : '' ?><?= $ext ? ' target="_blank" rel="noopener"' : '' ?>>
          <span class="gnav__ico"><img src="<?= h(legacy($icon[0])) ?>" alt="" width="<?= $icon[1] ?>" height="<?= $icon[2] ?>" style="--w:<?= $icon[1] ?>px;--h:<?= $icon[2] ?>px;--r:<?= round($icon[1] / $icon[2], 4) ?>"></span>
          <span class="gnav__en"><?= h($en) ?><?= $ext ? ico('external', 'gnav__ext') : '' ?></span>
          <span class="gnav__ja"><?= h($ja) ?></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <span class="scroll-bar" aria-hidden="true"></span>
</header>

<main id="main">
