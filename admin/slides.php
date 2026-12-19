<?php
require dirname(__DIR__) . '/inc/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $errors = [];
    $old    = load_data('slides');
    $byId   = array_column($old, null, 'id');
    $post   = (array)($_POST['slides'] ?? []);
    $order  = array_map('intval', (array)($_POST['order'] ?? []));
    $del    = array_map('intval', (array)($_POST['delete'] ?? []));
    $unused = [];   // 使わなくなった画像（保存できたら消す）
    $newImg = [];   // 今回アップロードした画像（失敗したら消す）

    $rows = [];
    foreach ($order as $sid) {
        if (!isset($byId[$sid]) || in_array($sid, $del, true)) continue;
        $s = $byId[$sid];
        $p = (array)($post[$sid] ?? []);
        $s['alt']     = trim((string)($p['alt'] ?? ''));
        $s['link']    = trim((string)($p['link'] ?? ''));
        $s['start']   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $p['start'] ?? '') ? $p['start'] : '';
        $s['end']     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $p['end'] ?? '') ? $p['end'] : '';
        $s['visible'] = !empty($p['visible']);
        if ($s['start'] && $s['end'] && $s['start'] > $s['end']) $errors[] = '表示期間の「から」と「まで」が逆になっているスライドがあります';
        if ($s['link'] && !preg_match('#^(https?://|news/|[a-z0-9_-]+\.php)#i', $s['link'])) $errors[] = 'リンク先は https:// から始まるURLか、お知らせを選んでください';
        // 画像の差し替え
        $f = $_FILES['replace']['error'][$sid] ?? UPLOAD_ERR_NO_FILE;
        if ($f !== UPLOAD_ERR_NO_FILE) {
            try {
                $path = save_upload([
                    'name' => $_FILES['replace']['name'][$sid], 'tmp_name' => $_FILES['replace']['tmp_name'][$sid],
                    'error' => $f, 'size' => $_FILES['replace']['size'][$sid], 'type' => '',
                ], 'slides');
                $unused[] = $s['image'];
                $newImg[] = $path;
                $s['image'] = $path;
            } catch (RuntimeException $e) {
                $errors[] = '画像の差し替え：' . $e->getMessage();
            }
        }
        $rows[] = $s;
    }
    foreach ($del as $sid) if (isset($byId[$sid])) $unused[] = $byId[$sid]['image'];

    // 新しいスライド（後ろに足す）
    $nid = next_id($old);
    foreach (files_list('new_slides') as $f) {
        try {
            $path = save_upload($f, 'slides');
            $newImg[] = $path;
            $rows[] = ['id' => $nid++, 'image' => $path, 'alt' => '', 'link' => '', 'start' => '', 'end' => '', 'visible' => true];
        } catch (RuntimeException $e) {
            $errors[] = $f['name'] . '：' . $e->getMessage();
        }
    }

    if ($errors) {
        foreach ($newImg as $p) delete_upload($p);
        flash('保存できませんでした。' . implode('／', array_unique($errors)), 'err');
    } else {
        update_data('slides', function (&$data) use ($rows) { $data = $rows; });
        foreach ($unused as $p) delete_upload($p);
        flash('スライドを保存しました。');
    }
    redirect(url('admin/slides.php'));
}

$slides = load_data('slides');
$news   = published_news();

$admin_title   = 'トップのスライド';
$admin_current = 'slides';
$admin_actions = '<a class="a-btn" href="' . h(url('')) . '" target="_blank" rel="noopener">' . ico('eye') . 'トップを見る</a>'
    . '<button class="a-btn a-btn--primary" type="submit" form="slides-form" data-save>' . ico('save') . '保存</button>';
require dirname(__DIR__) . '/inc/admin_header.php';
?>

<p class="a-intro">
  上から順にトップページで流れます。<b>表示期間</b>を入れておくと、その期間だけ自動で表示されます（例：グランプリの告知を 12/30 まで）。<br>
  画像の中の文字は読み上げや検索に使われないため、<b>説明</b>に画像の内容（日付や催しの名前など）を書いてください。
</p>

<form id="slides-form" class="js-dirty" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <ol class="a-slides js-sortable">
    <?php foreach ($slides as $i => $s): [$st, $stLabel] = slide_state($s); $sid = (int)$s['id']; ?>
    <li class="a-slide" data-id="<?= $sid ?>">
      <input type="hidden" name="order[]" value="<?= $sid ?>">
      <div class="a-slide__img">
        <img src="<?= h(img_url($s['image'])) ?>" alt="">
        <span class="a-st a-st--<?= h($st) ?>"><?= h($stLabel) ?></span>
        <label class="a-slide__replace">
          <?= ico('image') ?>画像を差し替え
          <input type="file" name="replace[<?= $sid ?>]" accept="image/jpeg,image/png,image/gif,image/webp">
        </label>
      </div>
      <div class="a-slide__fields">
        <label class="a-field"><span>説明（画像の内容）</span>
          <input type="text" name="slides[<?= $sid ?>][alt]" value="<?= h($s['alt'] ?? '') ?>" placeholder="例）KEIRINグランプリ2026 ご予約について（12/28〜12/30）">
        </label>
        <label class="a-field"><span>押したときに開くページ（なくても可）</span>
          <input type="text" name="slides[<?= $sid ?>][link]" value="<?= h($s['link'] ?? '') ?>" list="news-links" placeholder="お知らせを選ぶか、https:// から始まるURL">
        </label>
        <div class="a-field">
          <span>表示期間（空なら、ずっと）</span>
          <div class="a-range">
            <input type="date" name="slides[<?= $sid ?>][start]" value="<?= h($s['start'] ?? '') ?>" aria-label="表示の開始日">
            <span>から</span>
            <input type="date" name="slides[<?= $sid ?>][end]" value="<?= h($s['end'] ?? '') ?>" aria-label="表示の終了日">
            <span>まで</span>
          </div>
        </div>
        <label class="a-check"><input type="checkbox" name="slides[<?= $sid ?>][visible]" value="1"<?= !empty($s['visible']) ? ' checked' : '' ?>><span>表示する</span></label>
      </div>
      <div class="a-slide__ops">
        <span class="a-slide__no"><?= $i + 1 ?></span>
        <button type="button" class="a-icon-btn js-move" data-dir="-1" title="上へ"><?= ico('up') ?><span class="sr">上へ</span></button>
        <button type="button" class="a-icon-btn js-move" data-dir="1" title="下へ"><?= ico('down') ?><span class="sr">下へ</span></button>
        <button type="button" class="a-icon-btn a-icon-btn--danger js-remove-slide" title="削除"><?= ico('trash') ?><span class="sr">削除</span></button>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>

  <label class="a-drop js-drop">
    <?= ico('plus') ?>
    <span>スライドを追加する<br><small>画像をドラッグするか、押して選んでください（複数可）。横長（おすすめ 1720×1200 くらい）の画像がきれいに出ます。</small></span>
    <input type="file" name="new_slides[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
  </label>
  <ul class="a-images a-images--new js-new-preview"></ul>

  <datalist id="news-links">
    <?php foreach (array_slice($news, 0, 40) as $n): ?>
    <option value="news/detail.php?id=<?= (int)$n['id'] ?>"><?= h(fmt_date($n['date']) . ' ' . $n['title']) ?></option>
    <?php endforeach; ?>
  </datalist>
</form>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
