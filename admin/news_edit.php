<?php
require dirname(__DIR__) . '/inc/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$n  = $id ? find_news($id) : null;
if ($id && !$n) {
    flash('お知らせが見つかりませんでした。', 'err');
    redirect(url('admin/news.php'));
}
$is_new = !$n;
$n = $n ?? ['id' => 0, 'date' => today(), 'cat' => 'keirin', 'type' => 'info', 'title' => '', 'body' => '', 'images' => [], 'status' => 'publish'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // 削除
    if (($_POST['action'] ?? '') === 'delete' && !$is_new) {
        update_data('news', function (&$rows) use ($id) {
            $rows = array_values(array_filter($rows, fn($r) => (int)$r['id'] !== $id));
        });
        foreach ($n['images'] ?? [] as $img) delete_upload($img);
        flash('「' . $n['title'] . '」を削除しました。');
        redirect(url('admin/news.php'));
    }

    // 入力を受け取る
    $in = [
        'date'   => (string)($_POST['date'] ?? ''),
        'cat'    => (string)($_POST['cat'] ?? ''),
        'type'   => (string)($_POST['type'] ?? ''),
        'title'  => trim((string)($_POST['title'] ?? '')),
        'body'   => rtrim(str_replace("\r\n", "\n", (string)($_POST['body'] ?? ''))),
        'status' => ($_POST['status'] ?? '') === 'draft' ? 'draft' : 'publish',
    ];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['date']) || !strtotime($in['date'])) $errors['date'] = '日付を入れてください';
    if (!isset(NEWS_CATS[$in['cat']])) $errors['cat'] = '分類を選んでください';
    if (!isset(NEWS_TYPES[$in['type']])) $errors['type'] = '種類を選んでください';
    if ($in['title'] === '') $errors['title'] = 'タイトルを入れてください';
    if (mb_strlen($in['title']) > 100) $errors['title'] = 'タイトルは100文字までにしてください';

    // 画像：残すもの（並び順どおり）＋新しく追加したもの
    $keep = array_values(array_intersect((array)($_POST['keep'] ?? []), $n['images'] ?? []));
    $removed = array_diff($n['images'] ?? [], $keep);
    $added = [];
    foreach (files_list('new_images') as $f) {
        try {
            $added[] = save_upload($f, 'news');
        } catch (RuntimeException $e) {
            $errors['images'] = $f['name'] . '：' . $e->getMessage();
        }
    }
    $in['images'] = array_merge($keep, $added);

    if ($errors) {
        foreach ($added as $a) delete_upload($a);   // 失敗したときは今回の画像を残さない
        $in['images'] = $keep;
        $n = array_merge($n, $in);
    } else {
        $saved_id = update_data('news', function (&$rows) use ($in, $id, $is_new) {
            $in['updated'] = date('Y-m-d H:i:s');
            if ($is_new) {
                $in = ['id' => next_id($rows)] + $in + ['created' => date('Y-m-d H:i:s')];
                $rows[] = $in;
                return $in['id'];
            }
            foreach ($rows as &$r) {
                if ((int)$r['id'] === $id) { $r = array_merge($r, $in); break; }
            }
            return $id;
        });
        foreach ($removed as $img) delete_upload($img);
        $msg = $in['status'] === 'draft' ? '下書きとして保存しました。'
            : ($in['date'] > today() ? fmt_date($in['date']) . ' に公開されるよう保存しました。' : '保存しました。サイトに公開されています。');
        flash($msg);
        redirect(url('admin/news_edit.php?id=' . $saved_id));
    }
}

[$state, $stateLabel] = $is_new ? ['new', '新規'] : news_state($n);
$admin_title   = $is_new ? 'お知らせを書く' : 'お知らせを直す';
$admin_current = 'news';
$admin_actions =
    '<a class="a-btn a-btn--ghost" href="' . h(url('admin/news.php')) . '">' . ico('left') . '一覧へ</a>'
    . (!$is_new ? '<a class="a-btn" href="' . h(url('news/detail.php?id=' . $n['id'] . '&preview=1')) . '" target="_blank" rel="noopener">' . ico('eye') . 'サイトで見る</a>' : '')
    . '<button class="a-btn a-btn--primary" type="submit" form="news-form" data-save>' . ico('save') . '保存</button>';
require dirname(__DIR__) . '/inc/admin_header.php';
?>

<?php if ($errors): ?>
<div class="a-flash a-flash--err" role="alert"><?= ico('info') ?>入力を確かめてください：<?= h(implode('／', $errors)) ?></div>
<?php endif; ?>

<form id="news-form" class="a-form js-dirty" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="a-form__main">
    <label class="a-field<?= isset($errors['title']) ? ' is-err' : '' ?>">
      <span>タイトル <em>必須</em></span>
      <input type="text" name="title" value="<?= h($n['title']) ?>" maxlength="100" required placeholder="例）12月イベントスケジュール">
    </label>

    <label class="a-field">
      <span>本文</span>
      <textarea name="body" rows="14" placeholder="お知らせの内容を書いてください。"><?= h($n['body']) ?></textarea>
      <small class="a-help">
        空の行を入れると段落が分かれます。<code>**ここ**</code> のように囲むと太字になります。<br>
        URL は自動でリンクになります。YouTube の URL だけを1行で書くと、動画が埋め込まれます。
      </small>
    </label>

    <div class="a-field<?= isset($errors['images']) ? ' is-err' : '' ?>">
      <span>画像 <small>（1枚目が一覧の小さな画像になります。本文の下に並びます）</small></span>
      <ul class="a-images js-sortable">
        <?php foreach ($n['images'] ?? [] as $img): ?>
        <li class="a-image">
          <img src="<?= h(img_url($img)) ?>" alt="">
          <input type="hidden" name="keep[]" value="<?= h($img) ?>">
          <div class="a-image__ops">
            <button type="button" class="a-icon-btn js-move" data-dir="-1" title="前へ"><?= ico('left') ?></button>
            <button type="button" class="a-icon-btn js-move" data-dir="1" title="後ろへ"><?= ico('right') ?></button>
            <button type="button" class="a-icon-btn a-icon-btn--danger js-remove" title="この画像を外す"><?= ico('trash') ?></button>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <label class="a-drop js-drop">
        <?= ico('image') ?>
        <span>画像を追加する<br><small>ここに画像をドラッグするか、押して選んでください（複数可・JPG / PNG / GIF / WebP・<?= UPLOAD_MAX_MB ?>MBまで）</small></span>
        <input type="file" name="new_images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
      </label>
      <ul class="a-images a-images--new js-new-preview"></ul>
    </div>
  </div>

  <aside class="a-form__side">
    <div class="a-box">
      <h2>公開</h2>
      <p class="a-now">いまの状態：<span class="a-st a-st--<?= h($state) ?>"><?= h($stateLabel) ?></span></p>
      <label class="a-radio"><input type="radio" name="status" value="publish"<?= $n['status'] !== 'draft' ? ' checked' : '' ?>><span>公開する</span></label>
      <label class="a-radio"><input type="radio" name="status" value="draft"<?= $n['status'] === 'draft' ? ' checked' : '' ?>><span>下書き（サイトに出さない）</span></label>
      <label class="a-field<?= isset($errors['date']) ? ' is-err' : '' ?>">
        <span>日付</span>
        <input type="date" name="date" value="<?= h($n['date']) ?>" required>
        <small class="a-help">先の日付にすると、その日になってから公開されます。</small>
      </label>
    </div>
    <div class="a-box">
      <h2>分類</h2>
      <?php foreach (NEWS_CATS as $k => $c): ?>
      <label class="a-radio a-radio--<?= h($k) ?>"><input type="radio" name="cat" value="<?= h($k) ?>"<?= $n['cat'] === $k ? ' checked' : '' ?>><span><?= h($c['venue']) ?><small><?= h($c['label']) ?></small></span></label>
      <?php endforeach; ?>
      <h2>種類</h2>
      <?php foreach (NEWS_TYPES as $k => $label): ?>
      <label class="a-radio"><input type="radio" name="type" value="<?= h($k) ?>"<?= ($n['type'] ?? '') === $k ? ' checked' : '' ?>><span><?= h($label) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?php if (!$is_new): ?>
    <p class="a-meta">
      <?php if (!empty($n['created'])): ?>作成：<?= h($n['created']) ?><br><?php endif; ?>
      <?php if (!empty($n['updated'])): ?>最終更新：<?= h($n['updated']) ?><?php endif; ?>
    </p>
    <?php endif; ?>
  </aside>
</form>

<?php if (!$is_new): ?>
<form class="a-danger js-confirm" method="post" data-confirm="このお知らせを削除します。元に戻せません。よろしいですか？">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="a-btn a-btn--danger-line" type="submit"><?= ico('trash') ?>このお知らせを削除する</button>
</form>
<?php endif; ?>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
