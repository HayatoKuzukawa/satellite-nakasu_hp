<?php
require dirname(__DIR__) . '/inc/functions.php';
$user = require_login();

$news   = load_data('news');
sort_news($news);
$counts = ['publish' => 0, 'wait' => 0, 'draft' => 0];
foreach ($news as $n) $counts[news_state($n)[0]]++;
$slides = load_data('slides');
$active = active_slides();

$admin_title   = 'ホーム';
$admin_current = 'dashboard';
$admin_actions = '<a class="a-btn a-btn--primary" href="' . h(url('admin/news_edit.php')) . '">' . ico('plus') . 'お知らせを書く</a>';
require dirname(__DIR__) . '/inc/admin_header.php';
?>

<?php if ($user['role'] === 'admin' && ADMIN_JAPAN_ONLY && !jp_ip_list()): ?>
<p class="a-flash a-flash--err"><?= ico('info') ?>日本の IP アドレスの一覧がまだ無いため、管理画面が国外からも開ける状態です。<a href="<?= h(url('admin/logs.php')) ?>">ログイン記録</a>の画面で「一覧を更新する」を押してください。</p>
<?php endif; ?>

<div class="a-cards">
  <a class="a-card" href="<?= h(url('admin/news.php')) ?>">
    <span class="a-card__ico"><?= ico('news') ?></span>
    <span class="a-card__label">お知らせ</span>
    <span class="a-card__num"><?= count($news) ?><small>件</small></span>
    <span class="a-card__sub">公開中 <?= $counts['publish'] ?>／公開待ち <?= $counts['wait'] ?>／下書き <?= $counts['draft'] ?></span>
  </a>
  <a class="a-card" href="<?= h(url('admin/slides.php')) ?>">
    <span class="a-card__ico"><?= ico('image') ?></span>
    <span class="a-card__label">トップのスライド</span>
    <span class="a-card__num"><?= count($active) ?><small>枚 表示中</small></span>
    <span class="a-card__sub">登録 <?= count($slides) ?>枚</span>
  </a>
  <a class="a-card" href="<?= h(url('admin/schedule.php')) ?>">
    <span class="a-card__ico"><?= ico('calendar') ?></span>
    <span class="a-card__label">開催スケジュール</span>
    <?php $last = fn($k) => ($ms = schedule_venue($k)['months']) ? month_label(end($ms)['month']) . '分まで' : '未登録'; ?>
    <span class="a-card__num a-card__num--text"><?= h($last('satellite')) ?></span>
    <span class="a-card__sub">BAOO博多：<?= h($last('baoo')) ?></span>
  </a>
</div>

<section class="a-panel">
  <div class="a-panel__head">
    <h2>最近のお知らせ</h2>
    <a href="<?= h(url('admin/news.php')) ?>">すべて見る<?= ico('right') ?></a>
  </div>
  <table class="a-table">
    <thead><tr><th>日付</th><th>状態</th><th>分類</th><th>タイトル</th></tr></thead>
    <tbody>
      <?php foreach (array_slice($news, 0, 8) as $n): [$st, $stLabel] = news_state($n); ?>
      <tr>
        <td class="nowrap"><?= h(fmt_date($n['date'])) ?></td>
        <td><span class="a-st a-st--<?= h($st) ?>"><?= h($stLabel) ?></span></td>
        <td class="nowrap"><?= h(NEWS_CATS[$n['cat']]['venue'] ?? '') ?></td>
        <td><a href="<?= h(url('admin/news_edit.php?id=' . $n['id'])) ?>"><?= h($n['title']) ?></a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
