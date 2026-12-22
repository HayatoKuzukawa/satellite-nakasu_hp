<?php
require dirname(__DIR__) . '/inc/functions.php';
require_login();

$where = [
    'satellite' => 'トップに今月から' . SCHEDULE_TOP_MONTHS . 'か月分、「サテライト中洲」のページに' . SCHEDULE_PAGE_MONTHS . 'か月分まで出ます（3か月分のときは横スライド）',
    'baoo'      => 'トップに今月から' . SCHEDULE_TOP_MONTHS . 'か月分出ます',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old = load_data('schedule');
    $new = $old;
    $errors = $unused = $added = [];

    foreach (SCHEDULE_VENUES as $key => [$title]) {
        $v = schedule_venue($key);
        $oldMonths = array_column($v['months'], null, 'id');
        $nextId = next_id($v['months']);
        $months = $seen = [];

        foreach ((array)($_POST[$key]['m'] ?? []) as $mkey => $p) {
            $mkey = (string)$mkey;
            if (!preg_match('/^(\d+|n\d+)$/', $mkey)) continue;
            $ym = trim((string)($p['month'] ?? ''));
            $label = $ym !== '' ? month_label($ym) : '月が未入力の枠';
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ym)) {
                $errors[] = $title . '：「何月分か」を選んでください';
                continue;
            }
            if (isset($seen[$ym])) {
                $errors[] = $title . '：' . $label . 'が2つあります。1つにまとめてください';
                continue;
            }
            $seen[$ym] = true;

            // 残す画像（並び順・説明は画面のとおり）
            $prev = ctype_digit($mkey) ? ($oldMonths[(int)$mkey] ?? null) : null;
            $have = array_column($prev['images'] ?? [], null, 'image');
            $imgs = [];
            foreach ((array)($p['keep'] ?? []) as $i => $path) {
                if (!isset($have[$path])) continue;
                $imgs[] = [
                    'image' => $path,
                    'alt'   => trim((string)($p['alt'][$i] ?? '')),
                    'label' => mb_substr(trim((string)($p['label'][$i] ?? '')), 0, 20),
                    'from'  => max(1, min(31, (int)($p['from'][$i] ?? 1))),
                ];
                unset($have[$path]);
            }
            foreach ($have as $path => $_) $unused[] = $path;
            if ($prev) unset($oldMonths[(int)$mkey]);

            // 追加した画像
            foreach (files_list('img_' . $key . '_' . $mkey) as $f) {
                try {
                    $path = save_upload($f, 'schedule');
                    $added[] = $path;
                    $imgs[] = ['image' => $path, 'alt' => $label . ' 開催スケジュール（' . $title . '）', 'label' => '', 'from' => 1];
                } catch (RuntimeException $e) {
                    $errors[] = $title . ' ' . $label . '：' . $e->getMessage();
                }
            }
            // 2枚以上あるときは「前半・後半」の切り替えになる。名前と開始日が空なら仮に入れておく
            if (count($imgs) >= 2) {
                // まず開始日の順に並べる（同じ日のときは画面の並び順のまま）
                usort($imgs, fn($a, $b) => $a['from'] <=> $b['from']);
                $names = count($imgs) === 2 ? ['前半', '後半'] : [];
                foreach ($imgs as $i => &$im) {
                    if ($im['label'] === '') $im['label'] = $names[$i] ?? ($i + 1) . '枚目';
                    if ($i > 0 && $im['from'] <= $imgs[$i - 1]['from']) $im['from'] = min(31, $imgs[$i - 1]['from'] + 15);
                }
                unset($im);
            }
            $months[] = ['id' => $prev ? (int)$mkey : $nextId++, 'month' => $ym, 'images' => $imgs];
        }
        // 画面で削除した月の画像
        foreach ($oldMonths as $m) foreach ($m['images'] ?? [] as $img) $unused[] = $img['image'];

        usort($months, fn($a, $b) => strcmp($a['month'], $b['month']));
        $new[$key] = ['title' => $v['title'], 'link' => $v['link'], 'months' => $months];
    }

    if ($errors) {
        foreach ($added as $a) delete_upload($a);
        flash('保存できませんでした。' . implode('／', array_unique($errors)), 'err');
    } else {
        update_data('schedule', function (&$d) use ($new) { $d = $new; });
        foreach ($unused as $u) delete_upload($u);
        flash('開催スケジュールを保存しました。');
    }
    redirect(url('admin/schedule.php'));
}

$admin_title   = '開催スケジュール';
$admin_current = 'schedule';
$admin_actions = '<a class="a-btn" href="' . h(url('#schedule')) . '" target="_blank" rel="noopener">' . ico('eye') . 'サイトで見る</a>'
    . '<button class="a-btn a-btn--primary" type="submit" form="schedule-form" data-save>' . ico('save') . '保存</button>';
require dirname(__DIR__) . '/inc/admin_header.php';

/** 1か月分の枠（$m が null なら新しく足す枠のひな形） */
function month_box(string $key, string $mkey, ?array $m): void
{
    $state = $m ? schedule_state($key, $m) : ['draft', '新しく追加（保存すると反映）'];
    $name = h($key) . '[m][' . h($mkey) . ']'; ?>
  <li class="a-month<?= $state[0] === 'done' ? ' is-done' : '' ?>">
    <div class="a-month__head">
      <label class="a-month__ym"><span>何月分か</span>
        <input type="month" name="<?= $name ?>[month]" value="<?= h($m['month'] ?? '') ?>" required>
      </label>
      <span class="a-st a-st--<?= h($state[0] === 'done' ? 'end' : $state[0]) ?>"><?= h($state[1]) ?></span>
      <button type="button" class="a-icon-btn a-icon-btn--danger js-remove-month" title="この月を削除"><?= ico('trash') ?></button>
    </div>
    <ul class="a-images a-images--wide js-sortable">
      <?php foreach ($m['images'] ?? [] as $img): ?>
      <li class="a-image">
        <img src="<?= h(img_url($img['image'])) ?>" alt="">
        <input type="hidden" name="<?= $name ?>[keep][]" value="<?= h($img['image']) ?>">
        <input class="a-image__alt" type="text" name="<?= $name ?>[alt][]" value="<?= h($img['alt'] ?? '') ?>" placeholder="画像の説明" aria-label="画像の説明">
        <div class="a-image__half">
          <label><span>名前</span><input type="text" name="<?= $name ?>[label][]" value="<?= h($img['label'] ?? '') ?>" placeholder="例）前半" maxlength="20"></label>
          <label><span>何日から</span><input type="number" name="<?= $name ?>[from][]" value="<?= (int)($img['from'] ?? 1) ?>" min="1" max="31">日</label>
        </div>
        <div class="a-image__ops">
          <button type="button" class="a-icon-btn js-move" data-dir="-1" title="前へ"><?= ico('left') ?></button>
          <button type="button" class="a-icon-btn js-move" data-dir="1" title="後ろへ"><?= ico('right') ?></button>
          <button type="button" class="a-icon-btn a-icon-btn--danger js-remove" title="この画像を外す"><?= ico('trash') ?></button>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <label class="a-drop a-drop--small js-drop">
      <?= ico('plus') ?>
      <span>画像を追加<small>ドラッグするか、押して選んでください（前半・後半など複数可）</small></span>
      <input type="file" name="img_<?= h($key) ?>_<?= h($mkey) ?>[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
    </label>
    <ul class="a-images a-images--new js-new-preview"></ul>
  </li>
<?php }
?>

<p class="a-intro">月ごとにスケジュール画像を登録します。先の月を前もって登録しておけば、その月になると自動で表示され、終わった月は自動で出なくなります。<br>
1か月に画像が2枚以上あるとき（前半・後半など）は、トップで切り替えて見せます。画像ごとに「名前」と「何日から」を入れてください。今日の日付に合う方が最初に開きます。</p>

<form id="schedule-form" class="a-sch js-dirty" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <?php foreach (SCHEDULE_VENUES as $key => [$title]): $v = schedule_venue($key); ?>
  <section class="a-panel" data-venue="<?= h($key) ?>">
    <div class="a-panel__head">
      <h2><?= h($title) ?></h2>
      <small><?= h($where[$key]) ?></small>
    </div>
    <ul class="a-months js-months">
      <?php foreach ($v['months'] as $m) month_box($key, (string)$m['id'], $m); ?>
    </ul>
    <template class="js-month-tpl"><?php month_box($key, '__KEY__', null); ?></template>
    <button type="button" class="a-btn a-add-month js-add-month"><?= ico('plus') ?>月を追加</button>
  </section>
  <?php endforeach; ?>
</form>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
