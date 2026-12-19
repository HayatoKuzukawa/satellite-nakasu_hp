<?php
require dirname(__DIR__) . '/inc/functions.php';
require_login();

// 削除（一覧から）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    $id = (int)$_POST['id'];
    $removed = update_data('news', function (&$rows) use ($id) {
        foreach ($rows as $i => $r) {
            if ((int)$r['id'] === $id) { array_splice($rows, $i, 1); return $r; }
        }
        return null;
    });
    if ($removed) {
        foreach ($removed['images'] ?? [] as $img) delete_upload($img);
        flash('「' . $removed['title'] . '」を削除しました。');
    }
    redirect(url('admin/news.php?' . http_build_query(array_intersect_key($_GET, array_flip(['cat', 'st', 'q', 'page'])))));
}

$cat = isset($_GET['cat'], NEWS_CATS[$_GET['cat']]) ? $_GET['cat'] : '';
$st  = in_array($_GET['st'] ?? '', ['publish', 'wait', 'draft'], true) ? $_GET['st'] : '';
$q   = trim((string)($_GET['q'] ?? ''));

$rows = load_data('news');
sort_news($rows);
$rows = array_values(array_filter($rows, function ($n) use ($cat, $st, $q) {
    if ($cat && $n['cat'] !== $cat) return false;
    if ($st && news_state($n)[0] !== $st) return false;
    if ($q !== '' && mb_stripos($n['title'] . "\n" . ($n['body'] ?? ''), $q) === false) return false;
    return true;
}));

$per   = 30;
$total = count($rows);
$pages = max(1, (int)ceil($total / $per));
$page  = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$rows  = array_slice($rows, ($page - 1) * $per, $per);
$qs    = fn($p) => '?' . http_build_query(array_filter(['cat' => $cat, 'st' => $st, 'q' => $q, 'page' => $p > 1 ? $p : null]));

$admin_title   = 'お知らせ';
$admin_current = 'news';
$admin_actions = '<a class="a-btn a-btn--primary" href="' . h(url('admin/news_edit.php')) . '">' . ico('plus') . '新しく書く</a>';
require dirname(__DIR__) . '/inc/admin_header.php';
?>

<form class="a-filter" method="get">
  <label><span>分類</span>
    <select name="cat" onchange="this.form.submit()">
      <option value="">すべて</option>
      <?php foreach (NEWS_CATS as $k => $c): ?><option value="<?= h($k) ?>"<?= $cat === $k ? ' selected' : '' ?>><?= h($c['venue']) ?>（<?= h($c['label']) ?>）</option><?php endforeach; ?>
    </select>
  </label>
  <label><span>状態</span>
    <select name="st" onchange="this.form.submit()">
      <option value="">すべて</option>
      <option value="publish"<?= $st === 'publish' ? ' selected' : '' ?>>公開中</option>
      <option value="wait"<?= $st === 'wait' ? ' selected' : '' ?>>公開待ち</option>
      <option value="draft"<?= $st === 'draft' ? ' selected' : '' ?>>下書き</option>
    </select>
  </label>
  <label class="a-filter__q"><span>言葉でさがす</span>
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="タイトル・本文">
  </label>
  <button class="a-btn" type="submit"><?= ico('search') ?>さがす</button>
  <?php if ($cat || $st || $q !== ''): ?><a class="a-link" href="<?= h(url('admin/news.php')) ?>">条件を外す</a><?php endif; ?>
</form>

<p class="a-count"><?= number_format($total) ?>件</p>

<div class="a-table-wrap">
<table class="a-table a-table--news">
  <thead><tr><th>日付</th><th>状態</th><th>分類</th><th>種類</th><th>画像</th><th>タイトル</th><th class="a-table__ops">操作</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?>
    <tr><td colspan="7" class="a-empty">該当するお知らせはありません。</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $n): [$s, $sLabel] = news_state($n); $th = news_thumb($n); ?>
    <tr>
      <td class="nowrap"><?= h(fmt_date($n['date'])) ?></td>
      <td><span class="a-st a-st--<?= h($s) ?>"><?= h($sLabel) ?></span></td>
      <td class="nowrap"><span class="a-cat a-cat--<?= h($n['cat']) ?>"><?= h(NEWS_CATS[$n['cat']]['venue'] ?? '') ?></span></td>
      <td class="nowrap"><?= h(NEWS_TYPES[$n['type'] ?? ''] ?? '') ?></td>
      <td><?php if ($th): ?><img class="a-thumb" src="<?= h($th) ?>" alt="" loading="lazy"><?php endif; ?></td>
      <td><a class="a-title" href="<?= h(url('admin/news_edit.php?id=' . $n['id'])) ?>"><?= h($n['title']) ?></a></td>
      <td class="a-table__ops">
        <a class="a-icon-btn" href="<?= h(url('admin/news_edit.php?id=' . $n['id'])) ?>" title="編集"><?= ico('edit') ?><span class="sr">編集</span></a>
        <a class="a-icon-btn" href="<?= h(url('news/detail.php?id=' . $n['id'] . '&preview=1')) ?>" target="_blank" rel="noopener" title="サイトで見る"><?= ico('eye') ?><span class="sr">サイトで見る</span></a>
        <form method="post" class="js-confirm" data-confirm="「<?= h($n['title']) ?>」を削除します。元に戻せません。よろしいですか？">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
          <button class="a-icon-btn a-icon-btn--danger" type="submit" title="削除"><?= ico('trash') ?><span class="sr">削除</span></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<?php if ($pages > 1): ?>
<nav class="a-pager">
  <?php for ($p = 1; $p <= $pages; $p++): ?>
    <?php if ($p === $page): ?><span aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= h($qs($p)) ?>"><?= $p ?></a><?php endif; ?>
  <?php endfor; ?>
</nav>
<?php endif; ?>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
