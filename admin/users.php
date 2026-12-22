<?php
/** ID の管理（管理者だけ）：一覧・追加・直す・止める・消す・パスワードの再発行 */
require dirname(__DIR__) . '/inc/functions.php';
$me = require_login('admin');

$mode = isset($_GET['new']) ? 'new' : (isset($_GET['id']) ? 'edit' : 'list');
$id   = (string)($_GET['id'] ?? '');
$all  = users();
$u    = $mode === 'edit' ? ($all[$id] ?? null) : null;
if ($mode === 'edit' && !$u) {
    flash('ID が見つかりませんでした。', 'err');
    redirect(url('admin/users.php'));
}
$errors = [];

/** パスワードを1回だけ画面に出す（管理者が担当者に伝えるため） */
function show_once(string $id, string $pw): void
{
    $_SESSION['shown_pw'] = [$id, $pw];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = (string)($_POST['action'] ?? 'save');

    // ---- 消す ----
    if ($action === 'delete' && $u) {
        if ($u['id'] === $me['id']) {
            flash('自分の ID は消せません。', 'err');
        } elseif ($u['role'] === 'admin' && $u['active'] && active_admin_count($all) <= 1) {
            flash('管理者が1人もいなくなるため、消せません。', 'err');
        } else {
            update_data('users', function (&$data) use ($id) { unset($data[$id]); });
            write_log('user', $me['id'], $id . ' を削除');
            flash('「' . $u['name'] . '（' . $id . '）」を消しました。');
        }
        redirect(url('admin/users.php'));
    }

    // ---- 追加・直す ----
    $in = [
        'id'          => $mode === 'new' ? strtolower(trim((string)($_POST['id'] ?? ''))) : $id,
        'name'        => trim((string)($_POST['name'] ?? '')),
        'role'        => isset(ROLES[$_POST['role'] ?? '']) ? $_POST['role'] : 'editor',
        'active'      => !empty($_POST['active']),
        'must_change' => !empty($_POST['must_change']),
    ];
    $pwMode = (string)($_POST['pw_mode'] ?? ($mode === 'new' ? 'auto' : 'keep'));   // keep / auto / input
    $pw = $pwMode === 'auto' ? generate_password() : (string)($_POST['password'] ?? '');

    if ($mode === 'new') {
        if (!valid_user_id($in['id'])) $errors[] = 'ID は半角の英小文字・数字・「-」「_」で3〜20文字にしてください（先頭は英数字）';
        elseif (isset($all[$in['id']])) $errors[] = 'その ID はもう使われています';
        $in['active'] = true;
    }
    if ($in['name'] === '' || mb_strlen($in['name']) > 30) $errors[] = '名前（どなたが使うか）を30文字までで入れてください';
    if ($pwMode === 'input') $errors = array_merge($errors, password_problems($pw, $in['id']));
    // 自分を止めたり、管理者を外したりして、だれも管理できなくなるのを防ぐ
    if ($mode === 'edit' && $u['id'] === $me['id'] && (!$in['active'] || $in['role'] !== 'admin')) {
        $errors[] = '自分の ID を止めたり、管理者から外したりはできません';
    }
    if ($mode === 'edit' && $u['role'] === 'admin' && $u['active'] && (!$in['active'] || $in['role'] !== 'admin') && active_admin_count($all) <= 1) {
        $errors[] = '管理者が1人もいなくなるため、変えられません';
    }

    if (!$errors) {
        update_data('users', function (&$data) use ($in, $mode, $pwMode, $pw) {
            if ($mode === 'new') {
                $data[$in['id']] = new_user_row($in['id'], $in['name'], $in['role'], password_hash($pw, PASSWORD_DEFAULT), $in['must_change']);
                return;
            }
            $r = &$data[$in['id']];
            $r['name'] = $in['name'];
            $r['role'] = $in['role'];
            if ($r['active'] && !$in['active']) $r['pw_ver']++;   // 止めたら、いまのログインも切る
            $r['active'] = $in['active'];
            if ($pwMode !== 'keep') {
                $r['hash'] = password_hash($pw, PASSWORD_DEFAULT);
                $r['pw_ver']++;
                $r['pw_changed'] = date('Y-m-d H:i:s');
            }
            $r['must_change'] = $in['must_change'];
        });
        $note = $mode === 'new' ? $in['id'] . ' を追加' : $in['id'] . ' を変更' . ($pwMode !== 'keep' ? '（パスワード再発行）' : '');
        write_log('user', $me['id'], $note);
        if ($pwMode !== 'keep') show_once($in['id'], $pw);
        flash($mode === 'new' ? 'ID「' . $in['id'] . '」を追加しました。' : '保存しました。');
        redirect(url('admin/users.php?id=' . rawurlencode($in['id'])));
    }
    $u = array_merge($u ?? new_user_row($in['id'], $in['name'], $in['role'], ''), $in);
}

$shown = $_SESSION['shown_pw'] ?? null;
unset($_SESSION['shown_pw']);

$admin_current = 'users';
if ($mode === 'list') {
    $admin_title   = 'ID の管理';
    $admin_actions = '<a class="a-btn a-btn--primary" href="' . h(url('admin/users.php?new=1')) . '">' . ico('plus') . 'ID を追加</a>';
} else {
    $admin_title   = $mode === 'new' ? 'ID を追加' : 'ID を直す';
    $admin_actions = '<a class="a-btn a-btn--ghost" href="' . h(url('admin/users.php')) . '">' . ico('left') . '一覧へ</a>'
        . '<button class="a-btn a-btn--primary" type="submit" form="user-form" data-save>' . ico('save') . ($mode === 'new' ? '追加' : '保存') . '</button>';
}
require dirname(__DIR__) . '/inc/admin_header.php';

$state = function (array $r): array {
    if (!$r['active']) return ['off', '停止中'];
    if ($r['must_change']) return ['wait', 'パスワード変更待ち'];
    return ['on', '使用中'];
};
?>

<?php if ($shown): ?>
<div class="a-flash a-flash--info a-shown" role="status">
  <?= ico('key') ?>
  <div>
    <b>ID「<?= h($shown[0]) ?>」のパスワード</b>（この画面を離れると二度と表示されません。控えてから、ご本人に伝えてください）
    <p class="a-shown__pw"><code class="js-copy-src"><?= h($shown[1]) ?></code>
      <button type="button" class="a-btn js-copy">コピー</button></p>
  </div>
</div>
<?php endif; ?>
<?php if ($errors): ?>
<div class="a-flash a-flash--err" role="alert"><?= ico('info') ?>入力を確かめてください：<?= h(implode('／', array_unique($errors))) ?></div>
<?php endif; ?>

<?php if ($mode === 'list'): ?>
<p class="a-help">管理者はすべての画面を使えます。担当者は、お知らせ・トップのスライド・開催スケジュールを更新できます（ID の管理とログイン記録は見られません）。</p>
<div class="a-table-wrap">
  <table class="a-table">
    <thead><tr><th>ID</th><th>名前</th><th>権限</th><th>状態</th><th>最後のログイン</th><th>パスワードを変えた日</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($all as $r): [$st, $stLabel] = $state($r); ?>
      <tr>
        <td class="nowrap"><b><?= h($r['id']) ?></b><?= $r['id'] === $me['id'] ? ' <small>（自分）</small>' : '' ?></td>
        <td><?= h($r['name']) ?></td>
        <td class="nowrap"><?= h(ROLES[$r['role']] ?? $r['role']) ?></td>
        <td><span class="a-st a-st--<?= $st ?>"><?= h($stLabel) ?></span></td>
        <td class="nowrap"><?= h($r['last_login'] ? substr($r['last_login'], 0, 16) : '—') ?></td>
        <td class="nowrap"><?= h(substr($r['pw_changed'], 0, 10)) ?></td>
        <td class="nowrap"><a class="a-btn" href="<?= h(url('admin/users.php?id=' . rawurlencode($r['id']))) ?>"><?= ico('edit') ?>直す</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php else: $isMe = $mode === 'edit' && $u['id'] === $me['id']; ?>
<form id="user-form" class="a-panel a-narrow js-dirty" method="post" autocomplete="off">
  <?= csrf_field() ?>
  <?php if ($mode === 'new'): ?>
  <label class="a-field a-field--short"><span>ID <em>必須</em></span>
    <input type="text" name="id" value="<?= h($u['id'] ?? '') ?>" required pattern="[a-z0-9][a-z0-9_\-]{2,19}" maxlength="20" placeholder="例）nakasu-staff" autocapitalize="off" spellcheck="false">
    <small class="a-help">ログインのときに入れるもの。半角の英小文字・数字・「-」「_」で3〜20文字。あとから変えられません</small></label>
  <?php else: ?>
  <p class="a-help" style="margin-top:0">ID：<b><?= h($u['id']) ?></b>（作った日 <?= h(substr($u['created'], 0, 10)) ?>）</p>
  <?php endif; ?>

  <label class="a-field a-field--short"><span>名前 <em>必須</em> <small>（どなたが使うか）</small></span>
    <input type="text" name="name" value="<?= h($u['name'] ?? '') ?>" required maxlength="30" placeholder="例）サテライト中洲 担当"></label>

  <fieldset class="a-field a-fieldset"><legend>権限</legend>
    <?php foreach (ROLES as $k => $label): ?>
    <label class="a-radio"><input type="radio" name="role" value="<?= $k ?>"<?= ($u['role'] ?? 'editor') === $k ? ' checked' : '' ?><?= $isMe ? ' disabled' : '' ?>>
      <?= h($label) ?> <small class="a-help"><?= $k === 'admin' ? '（すべて＋ID の管理・ログイン記録）' : '（お知らせ・スライド・開催スケジュールの更新）' ?></small></label>
    <?php endforeach; ?>
    <?php if ($isMe): ?><input type="hidden" name="role" value="admin"><?php endif; ?>
  </fieldset>

  <?php if ($mode === 'edit'): ?>
  <label class="a-check"><input type="checkbox" name="active" value="1"<?= $u['active'] ? ' checked' : '' ?><?= $isMe ? ' disabled' : '' ?>> この ID を使えるようにする <small class="a-help">（外すと、すぐにログインできなくなります）</small></label>
  <?php if ($isMe): ?><input type="hidden" name="active" value="1"><?php endif; ?>
  <?php endif; ?>

  <fieldset class="a-field a-fieldset"><legend>パスワード</legend>
    <?php if ($mode === 'edit'): ?>
    <label class="a-radio"><input type="radio" name="pw_mode" value="keep" checked> 変えない</label>
    <?php endif; ?>
    <label class="a-radio"><input type="radio" name="pw_mode" value="auto"<?= $mode === 'new' ? ' checked' : '' ?>> 自動で作る（おすすめ・保存したあと1回だけ表示します）</label>
    <label class="a-radio"><input type="radio" name="pw_mode" value="input" class="js-pw-input-mode"> 自分で決める</label>
    <div class="a-pw-input js-pw-input" hidden>
      <input type="text" name="password" class="js-pw" data-id="<?= h($u['id'] ?? '') ?>" maxlength="64" autocomplete="new-password" spellcheck="false" placeholder="新しいパスワード">
      <?= pw_rules_html() ?>
    </div>
    <?php if ($isMe): ?><p class="a-help">自分のパスワードは「<a href="<?= h(url('admin/password.php')) ?>">パスワードを変える</a>」からでも変えられます。</p><?php endif; ?>
  </fieldset>

  <label class="a-check"><input type="checkbox" name="must_change" value="1"<?= ($mode === 'new' || !empty($u['must_change'])) ? ' checked' : '' ?>> 次のログインのときに、ご本人にパスワードを変えてもらう</label>
</form>

<?php if ($mode === 'edit' && !$isMe): ?>
<form method="post" class="a-narrow js-confirm" data-confirm="ID「<?= h($u['id']) ?>」を消します。元に戻せません。よろしいですか？（一時的に止めるだけなら「この ID を使えるようにする」を外してください）">
  <?= csrf_field() ?><input type="hidden" name="action" value="delete">
  <button class="a-btn a-btn--danger-line" type="submit"><?= ico('trash') ?>この ID を消す</button>
</form>
<?php endif; ?>
<?php endif; ?>

<?php require dirname(__DIR__) . '/inc/admin_footer.php'; ?>
