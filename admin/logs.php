<?php
/** ログイン記録（管理者だけ）と、国外からの接続の制限の状態 */
require dirname(__DIR__) . '/inc/functions.php';
$me = require_login('admin');

// 日本の IP の一覧を更新する
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_ip') {
    check_csrf();
    @set_time_limit(120);
    try {
        flash('日本の IP アドレスの一覧を更新しました（' . update_jp_ip_list() . '）。');
    } catch (Throwable $e) {
        flash('更新できませんでした：' . $e->getMessage(), 'err');
    }
    redirect(url('admin/logs.php'));
}

$months = log_months();
$ym     = in_array($_GET['m'] ?? '', $months, true) ? $_GET['m'] : ($months[0] ?? date('Y-m'));
$res    = isset(LOG_RESULTS[$_GET['r'] ?? '']) ? $_GET['r'] : '';
$rows   = read_log($ym);
$count  = array_count_values(array_column($rows, 'result'));
if ($res) $rows = array_values(array_filter($rows, fn($r) => $r['result'] === $res));
$per    = 100;
$pages  = max(1, (int)ceil(count($rows) / $per));
$page   = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$total  = count($rows);
$rows   = array_slice($rows, ($page - 1) * $per, $per);
$qs     = fn(array $q) => '?' . http_build_query(array_filter($q + ['m' => $ym, 'r' => $res]));

$list    = jp_ip_list();
$myIp    = client_ip();
$myPlace = ip_country($myIp);

$admin_title   = 'ログイン記録';
$admin_current = 'logs';
require dirname(__DIR__) . '/inc/admin_header.php';

$cls = fn(string $r) => match ($r) {
    'ok', 'logout', 'password', 'user' => 'on',
    'fail', 'locked' => 'wait',
    default => 'err',
};
$placeLabel = fn(string $c) => match ($c) { 'JP' => '日本', 'LOCAL' => '社内・手元', default => $c };
?>

<section class="a-panel">
  <div class="a-panel__head"><h2>国外からの接続の制限</h2></div>
  <?php if (!ADMIN_JAPAN_ONLY): ?>
  <p class="a-flash a-flash--err"><?= ico('info') ?>いまは制限していません（inc/config.php の ADMIN_JAPAN_ONLY が false）。</p>
  <?php elseif (!$list): ?>
  <p class="a-flash a-flash--err"><?= ico('info') ?>日本の IP アドレスの一覧がまだ無いため、<b>いまは国外からも開けます</b>。下の「一覧を更新する」を押してください。</p>
  <?php else: ?>
  <p>管理画面（ログイン画面を含む）は、<b>日本国内からだけ</b>開けます。国外からは「ご利用いただけません」と表示し、この記録に「国外のため拒否」と残します。</p>
  <?php endif; ?>
  <ul class="a-help">
    <li>いまお使いの場所：<?= h($myIp) ?>（<?= h($placeLabel($myPlace)) ?>）</li>
    <li>日本の IP アドレスの一覧：<?= $list ? h(substr($list['updated'], 0, 16)) . ' に更新（IPv4 ' . number_format(count($list['v4'])) . '件・IPv6 ' . number_format(count($list['v6'] ?? [])) . '件）' : '未取得' ?>
      ／ アジア太平洋の IP アドレスを管理している APNIC が公開している一覧を使います。数か月に1回ほど更新してください。</li>
    <?php if (ADMIN_ALLOW_IPS): ?><li>国外からでも開ける IP アドレス：<?= h(implode('、', ADMIN_ALLOW_IPS)) ?></li><?php endif; ?>
  </ul>
  <form method="post" class="js-busy">
    <?= csrf_field() ?><input type="hidden" name="action" value="update_ip">
    <button class="a-btn" type="submit"><?= ico('shield') ?>一覧を更新する</button>
    <small class="a-help">（APNIC からデータを受け取ります。1分ほどかかることがあります）</small>
  </form>
</section>

<section class="a-panel">
  <div class="a-panel__head">
    <h2>ログインの記録</h2>
    <small><?= LOG_KEEP_MONTHS ?>か月分を残します</small>
  </div>
  <form class="a-filter" method="get">
    <label>月 <select name="m" onchange="this.form.submit()">
      <?php foreach ($months ?: [$ym] as $m): ?><option value="<?= h($m) ?>"<?= $m === $ym ? ' selected' : '' ?>><?= h(month_label($m)) ?></option><?php endforeach; ?>
    </select></label>
    <label>内容 <select name="r" onchange="this.form.submit()">
      <option value="">すべて</option>
      <?php foreach (LOG_RESULTS as $k => $label): ?><option value="<?= $k ?>"<?= $k === $res ? ' selected' : '' ?>><?= h($label) ?>（<?= (int)($count[$k] ?? 0) ?>）</option><?php endforeach; ?>
    </select></label>
    <noscript><button class="a-btn" type="submit">表示</button></noscript>
  </form>
  <div class="a-table-wrap">
    <table class="a-table">
      <thead><tr><th>日時</th><th>内容</th><th>ID</th><th>場所</th><th>IP アドレス</th><th>端末</th><th>メモ</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="nowrap"><?= h($r['t']) ?></td>
          <td class="nowrap"><span class="a-st a-st--<?= $cls($r['result']) ?>"><?= h(LOG_RESULTS[$r['result']] ?? $r['result']) ?></span></td>
          <td class="nowrap"><?= h($r['id'] !== '' ? $r['id'] : '—') ?></td>
          <td class="nowrap"><?= h($placeLabel($r['country'])) ?></td>
          <td class="nowrap"><code><?= h($r['ip']) ?></code></td>
          <td class="nowrap" title="<?= h($r['ua']) ?>"><?= h(ua_label($r['ua'])) ?></td>
          <td><?= h($r['note'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="7" class="a-empty">記録はありません</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
  <nav class="a-pager">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <?= $p === $page ? '<span aria-current="page">' . $p . '</span>' : '<a href="' . h($qs(['page' => $p > 1 ? $p : null])) . '">' . $p . '</a>' ?>
    <?php endfor; ?>
  </nav>
  <?php endif; ?>
  <p class="a-help"><?= h(month_label($ym)) ?>：<?= number_format($total) ?>件</p>
</section>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
