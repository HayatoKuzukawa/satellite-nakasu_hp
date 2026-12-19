<?php
require dirname(__DIR__) . '/inc/functions.php';

$id = (int)($_GET['id'] ?? 0);
$n  = find_news($id);

// 管理画面からの「プレビュー」はログイン中なら非公開でも見られる
$preview = false;
if ($n && (($n['status'] ?? '') !== 'publish' || $n['date'] > today())) {
    if (isset($_GET['preview'])) {
        start_session();
        $preview = !empty($_SESSION['user']);
    }
    if (!$preview) $n = null;
}

if (!$n) {
    http_response_code(404);
    require dirname(__DIR__) . '/404.php';
    exit;
}

// 前後の記事（同じ並び順で）
$list = published_news();
$prev = $next = null;
foreach ($list as $i => $row) {
    if ((int)$row['id'] === $id) {
        $next = $list[$i - 1] ?? null;   // 新しい記事
        $prev = $list[$i + 1] ?? null;   // 古い記事
        break;
    }
}

$current    = 'news';
$page_title = $n['title'];
$page_desc  = news_excerpt($n, 60) ?: $n['title'];
if ($t = news_thumb($n)) $og_image = $t;
require dirname(__DIR__) . '/inc/header.php';
?>

<div class="page-head page-head--small">
  <div class="wrap"><p class="sec-title"><span class="sec-title__en">News</span><span class="sec-title__ja">お知らせ</span></p></div>
</div>

<article class="sec sec--first">
  <div class="wrap wrap--narrow">
    <?php if ($preview): ?>
    <p class="preview-note"><?= ico('eye') ?>プレビュー中です（まだ公開されていません）</p>
    <?php endif; ?>
    <nav class="crumbs" aria-label="現在地">
      <a href="<?= h(url('')) ?>">ホーム</a><span>/</span><a href="<?= h(url('news/')) ?>">お知らせ</a><span>/</span><a href="<?= h(url('news/?cat=' . $n['cat'])) ?>"><?= h(NEWS_CATS[$n['cat']]['label'] ?? '') ?></a>
    </nav>
    <header class="post-head">
      <p class="post-head__meta">
        <time datetime="<?= h($n['date']) ?>"><?= h(fmt_date($n['date'])) ?>（<?= h(week_ja($n['date'])) ?>）</time>
        <?= cat_badge($n['cat']) ?><?= type_badge($n['type'] ?? '') ?>
      </p>
      <h1 class="post-head__title"><?= h($n['title']) ?></h1>
    </header>

    <div class="post-body">
      <?= render_body($n) ?>
      <?php foreach ($n['images'] ?? [] as $img): ?>
      <figure><a href="<?= h(img_url($img)) ?>" class="js-zoom"><img src="<?= h(img_url($img)) ?>" alt="" loading="lazy"></a></figure>
      <?php endforeach; ?>
    </div>

    <nav class="post-nav" aria-label="前後のお知らせ">
      <?php if ($prev): ?>
      <a class="post-nav__prev" href="<?= h(news_url($prev)) ?>"><small><?= ico('left') ?>前のお知らせ</small><?= h($prev['title']) ?></a>
      <?php else: ?><span></span><?php endif; ?>
      <?php if ($next): ?>
      <a class="post-nav__next" href="<?= h(news_url($next)) ?>"><small>次のお知らせ<?= ico('right') ?></small><?= h($next['title']) ?></a>
      <?php endif; ?>
    </nav>
    <p class="center"><a class="btn" href="<?= h(url('news/')) ?>">お知らせの一覧へ<?= ico('arrow') ?></a></p>
  </div>
</article>

<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
