<?php
require dirname(__DIR__) . '/inc/functions.php';

$cat  = isset($_GET['cat'], NEWS_CATS[$_GET['cat']]) ? $_GET['cat'] : null;
$rows = published_news($cat);
$total = count($rows);
$pages = max(1, (int)ceil($total / NEWS_PER_PAGE));
$page  = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$rows  = array_slice($rows, ($page - 1) * NEWS_PER_PAGE, NEWS_PER_PAGE);

/** ページ送りのURL */
function page_url(?string $cat, int $p): string
{
    $q = array_filter(['cat' => $cat, 'page' => $p > 1 ? $p : null]);
    return url('news/' . ($q ? '?' . http_build_query($q) : ''));
}

$current    = 'news';
$page_title = ($cat ? NEWS_CATS[$cat]['label'] . 'の' : '') . 'お知らせ' . ($page > 1 ? "（{$page}ページ目）" : '');
$page_desc  = 'サテライト中洲・BAOO博多・m HOLD\'EM 中洲のイベントやお知らせです。';
require dirname(__DIR__) . '/inc/header.php';
?>

<div class="page-head">
  <div class="wrap"><?= section_title('News', 'お知らせ', 'h1') ?></div>
</div>

<section class="sec sec--first">
  <div class="wrap">
    <nav class="tabs" aria-label="お知らせの種類">
      <a href="<?= h(url('news/')) ?>"<?= !$cat ? ' aria-current="page"' : '' ?>>すべて</a>
      <?php foreach (NEWS_CATS as $key => $c): ?>
      <a href="<?= h(page_url($key, 1)) ?>"<?= $cat === $key ? ' aria-current="page"' : '' ?>><?= h($c['label']) ?></a>
      <?php endforeach; ?>
    </nav>

    <p class="count"><?= number_format($total) ?>件中 <?= $total ? (($page - 1) * NEWS_PER_PAGE + 1) . '〜' . (($page - 1) * NEWS_PER_PAGE + count($rows)) : 0 ?>件目</p>
    <?= news_list($rows, true) ?>

    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="ページ送り">
      <?php if ($page > 1): ?><a class="pager__step" href="<?= h(page_url($cat, $page - 1)) ?>" rel="prev"><?= ico('left') ?>前へ</a><?php endif; ?>
      <ol>
        <?php
        // 1 … 4 5 [6] 7 8 … 21 のように出す
        $show = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], fn($p) => $p >= 1 && $p <= $pages));
        sort($show);
        $prev = 0;
        foreach ($show as $p):
          if ($p - $prev > 1): ?><li class="pager__gap">…</li><?php endif; ?>
        <li><?php if ($p === $page): ?><span aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= h(page_url($cat, $p)) ?>"><?= $p ?></a><?php endif; ?></li>
        <?php $prev = $p; endforeach; ?>
      </ol>
      <?php if ($page < $pages): ?><a class="pager__step" href="<?= h(page_url($cat, $page + 1)) ?>" rel="next">次へ<?= ico('right') ?></a><?php endif; ?>
    </nav>
    <?php endif; ?>
  </div>
</section>

<?php require dirname(__DIR__) . '/inc/footer.php'; ?>
