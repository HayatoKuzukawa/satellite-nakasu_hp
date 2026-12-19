<?php
/**
 * 共通の関数（データの読み書き・ログイン・画像アップロードなど）
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/parts.php';

date_default_timezone_set('Asia/Tokyo');
mb_internal_encoding('UTF-8');

/* ------------------------------------------------------------
 * 分類・ラベルの定義
 * ---------------------------------------------------------- */
const NEWS_CATS = [
    'keirin' => ['label' => 'けいりん・オートレース', 'venue' => 'サテライト中洲'],
    'keiba'  => ['label' => '競馬',                 'venue' => 'BAOO博多'],
    'poker'  => ['label' => 'ポーカー',             'venue' => "m HOLD'EM 中洲"],
];
const NEWS_TYPES = [
    'event' => 'イベント',
    'info'  => 'お知らせ',
];

/* ------------------------------------------------------------
 * 表示まわり
 * ---------------------------------------------------------- */
function h($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** サイト内のURLを作る */
function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

/** 旧サイト（WordPress）の画像URL */
function legacy(string $path): string
{
    return LEGACY_UPLOADS . ltrim($path, '/');
}

/**
 * 画像のパス
 *  wp:2026/11/xxx.png → 旧サイトの画像（LEGACY_UPLOADS の場所）
 *  http...            → そのまま
 *  uploads/...        → この管理画面でアップロードした画像
 */
function img_url(?string $path): string
{
    if (!$path) return '';
    if (str_starts_with($path, 'wp:')) return legacy(substr($path, 3));
    if (preg_match('#^https?://#', $path)) return $path;
    return url($path);
}

function fmt_date(string $ymd): string
{
    $t = strtotime($ymd);
    return $t ? date('Y.m.d', $t) : $ymd;
}

function week_ja(string $ymd): string
{
    $w = ['日', '月', '火', '水', '木', '金', '土'];
    $t = strtotime($ymd);
    return $t ? $w[(int)date('w', $t)] : '';
}

function today(): string
{
    return date('Y-m-d');
}

/* ------------------------------------------------------------
 * データ（JSONファイル）の読み書き
 * ---------------------------------------------------------- */
function data_file(string $name): string
{
    return DATA_DIR . '/' . $name . '.json';
}

function load_data(string $name, array $default = []): array
{
    $file = data_file($name);
    if (!is_file($file)) return $default;
    $fp = fopen($file, 'r');
    if (!$fp) return $default;
    flock($fp, LOCK_SH);
    $json = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    $data = json_decode((string)$json, true);
    return is_array($data) ? $data : $default;
}

/**
 * 読み込み → 変更 → 保存 を、ほかの人の保存とぶつからないようにまとめて行う。
 * 保存前に前の状態を data/backup に残す（直近 BACKUP_KEEP 件）。
 */
function update_data(string $name, callable $fn, array $default = [])
{
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
    $lock = fopen(DATA_DIR . '/.' . $name . '.lock', 'c');
    flock($lock, LOCK_EX);
    try {
        $data = load_data($name, $default);
        $result = $fn($data);           // $data は参照で書き換える
        write_data($name, $data);
        return $result;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function write_data(string $name, array $data): void
{
    $file = data_file($name);
    if (is_file($file) && $name !== 'login_fail') backup_data($name);   // ログイン失敗の記録は控え不要
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false || file_put_contents($tmp, $json) === false) {
        throw new RuntimeException('データを保存できませんでした');
    }
    rename($tmp, $file);
}

function backup_data(string $name): void
{
    $dir = DATA_DIR . '/backup';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    copy(data_file($name), $dir . '/' . $name . '-' . date('Ymd-His') . '.json');
    $old = glob($dir . '/' . $name . '-*.json') ?: [];
    sort($old);
    while (count($old) > BACKUP_KEEP) {
        @unlink(array_shift($old));
    }
}

function next_id(array $rows): int
{
    $max = 0;
    foreach ($rows as $r) $max = max($max, (int)($r['id'] ?? 0));
    return $max + 1;
}

/* ------------------------------------------------------------
 * お知らせ
 * ---------------------------------------------------------- */
function sort_news(array &$rows): void
{
    usort($rows, fn($a, $b) => [$b['date'], $b['id']] <=> [$a['date'], $a['id']]);
}

/** 公開中のお知らせ（予約投稿＝日付が未来のものは、その日まで出さない） */
function published_news(?string $cat = null): array
{
    $rows = array_filter(load_data('news'), function ($n) use ($cat) {
        if (($n['status'] ?? '') !== 'publish') return false;
        if (($n['date'] ?? '') > today()) return false;
        if ($cat && ($n['cat'] ?? '') !== $cat) return false;
        return true;
    });
    $rows = array_values($rows);
    sort_news($rows);
    return $rows;
}

function find_news(int $id): ?array
{
    foreach (load_data('news') as $n) {
        if ((int)$n['id'] === $id) return $n;
    }
    return null;
}

/** 管理画面での状態（公開中／公開待ち＝日付が未来／下書き） */
function news_state(array $n): array
{
    if (($n['status'] ?? '') !== 'publish') return ['draft', '下書き'];
    if (($n['date'] ?? '') > today()) return ['wait', '公開待ち'];
    return ['publish', '公開中'];
}

function news_url(array $n): string
{
    return url('news/detail.php?id=' . (int)$n['id']);
}

/**
 * 本文の表示（入力された文字はすべて安全な形に変換してから出す）
 *  ・空行で段落を分ける／改行はそのまま改行
 *  ・**ここ** で太字
 *  ・URL は自動でリンク
 *  ・YouTube の URL だけを1行で書くと動画を埋め込む
 */
function render_body(array $n): string
{
    $body = str_replace("\r\n", "\n", (string)($n['body'] ?? ''));
    $html = '';
    foreach (preg_split("/\n{2,}/u", trim($body)) as $para) {
        $para = trim($para);
        if ($para === '') continue;
        if (preg_match('#^https?://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([\w-]{6,})\S*$#', $para, $m)) {
            $html .= '<div class="post-video"><iframe src="https://www.youtube.com/embed/' . h($m[1]) . '" title="動画" loading="lazy" allowfullscreen></iframe></div>' . "\n";
            continue;
        }
        $p = h($para);
        $p = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $p);
        $p = preg_replace('#(https?://[^\s<]+)#u', '<a href="$1" target="_blank" rel="noopener">$1</a>', $p);
        $html .= '<p>' . nl2br($p, false) . "</p>\n";
    }
    return $html;
}

function news_excerpt(array $n, int $len = 70): string
{
    $t = (string)($n['body'] ?? '');
    $t = preg_replace('#https?://\S+#u', '', $t);
    $t = trim(preg_replace('/\s+/u', ' ', str_replace('**', '', $t)));
    return mb_strimwidth($t, 0, $len * 2, '…');
}

/** 一覧の小さな画像（1枚目の画像） */
function news_thumb(array $n): string
{
    return !empty($n['images'][0]) ? img_url($n['images'][0]) : '';
}

/* ------------------------------------------------------------
 * トップのスライド
 * ---------------------------------------------------------- */
/* ---------- 開催スケジュール ----------
   施設ごとに「月（2026-12 の形）＋画像」を並べて持つ。
   終わった月は自動で出なくなり、今月から順に出す。 */
const SCHEDULE_VENUES = [
    'satellite' => ['サテライト中洲', 'satellite.php'],
    'baoo'      => ['BAOO博多', 'https://www.baoo.jp/hakata'],
];

/** 施設のスケジュール（古い形のデータも読めるように直して返す） */
function schedule_venue(string $key): array
{
    $all = load_data('schedule');
    [$title, $link] = SCHEDULE_VENUES[$key] ?? [$key, ''];
    $v = $all[$key] ?? [];
    $months = $v['months'] ?? [];
    if (!$months && !empty($v['images'])) {   // 以前の「1か月だけ」の形
        $months = [['id' => 1, 'month' => month_from_text($v['month'] ?? ''), 'images' => $v['images']]];
    }
    usort($months, fn($a, $b) => strcmp($a['month'], $b['month']));
    return ['title' => $v['title'] ?? $title, 'link' => $v['link'] ?? $link, 'months' => $months];
}

/** 「2026年12月」→「2026-12」 */
function month_from_text(string $t): string
{
    return preg_match('/(\d{4})\D+(\d{1,2})/', $t, $m) ? sprintf('%04d-%02d', $m[1], $m[2]) : date('Y-m');
}

/** 「2026-12」→「2026年12月」 */
function month_label(string $ym): string
{
    return preg_match('/^(\d{4})-(\d{2})$/', $ym, $m) ? $m[1] . '年' . (int)$m[2] . '月' : $ym;
}

/** サイトに出す月（今月以降・画像あり）を先頭から $limit 件 */
function schedule_months(string $key, int $limit): array
{
    $now = date('Y-m', strtotime(today()));
    $rows = array_filter(schedule_venue($key)['months'], fn($m) => $m['month'] >= $now && !empty($m['images']));
    return array_slice(array_values($rows), 0, $limit);
}

/** 管理画面での状態：終了／トップと詳細に表示中／詳細のみ表示／表示待ち／画像なし */
function schedule_state(string $key, array $m): array
{
    $now = date('Y-m', strtotime(today()));
    if ($m['month'] < $now) return ['done', '終了（表示されません）'];
    if (empty($m['images'])) return ['draft', '画像がないため表示されません'];
    $ids = array_column(schedule_months($key, max(SCHEDULE_TOP_MONTHS, SCHEDULE_PAGE_MONTHS)), 'id');
    $i = array_search($m['id'], $ids, true);
    if ($i !== false && $i < SCHEDULE_TOP_MONTHS) return ['publish', $key === 'satellite' ? 'トップと詳細ページに表示中' : 'トップに表示中'];
    if ($i !== false && $key === 'satellite' && $i < SCHEDULE_PAGE_MONTHS) return ['publish', '詳細ページに表示中'];
    return ['wait', '表示待ち（前の月が終わると出ます）'];
}

function active_slides(): array
{
    $t = today();
    return array_values(array_filter(load_data('slides'), function ($s) use ($t) {
        if (empty($s['visible'])) return false;
        if (!empty($s['start']) && $s['start'] > $t) return false;
        if (!empty($s['end']) && $s['end'] < $t) return false;
        return true;
    }));
}

function slide_state(array $s): array
{
    $t = today();
    if (empty($s['visible'])) return ['off', '非表示'];
    if (!empty($s['start']) && $s['start'] > $t) return ['wait', '公開待ち'];
    if (!empty($s['end']) && $s['end'] < $t) return ['end', '期間終了'];
    return ['on', '表示中'];
}

/* ------------------------------------------------------------
 * ログイン・セキュリティ
 * ---------------------------------------------------------- */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('sn_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => url(''),   // お知らせのプレビューでも使うのでサイト全体
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function require_login(): string
{
    start_session();
    if (empty($_SESSION['user'])) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }
    // 一定時間操作がなければログアウト
    if (time() - ($_SESSION['last'] ?? 0) > SESSION_IDLE_MIN * 60) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . url('admin/login.php?timeout=1'));
        exit;
    }
    $_SESSION['last'] = time();
    return $_SESSION['user'];
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function check_csrf(): void
{
    start_session();
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('画面の有効期限が切れました。前の画面に戻って、もう一度お試しください。');
    }
}

/** ログイン失敗の回数を数えて、続けて失敗したら一時的に止める */
function login_locked(string $ip): int
{
    $f = load_data('login_fail');
    $r = $f[$ip] ?? null;
    if ($r && $r['count'] >= LOGIN_MAX_FAIL && time() - $r['time'] < LOGIN_LOCK_MIN * 60) {
        return (int)ceil((LOGIN_LOCK_MIN * 60 - (time() - $r['time'])) / 60);
    }
    return 0;
}

function login_fail(string $ip): void
{
    update_data('login_fail', function (&$f) use ($ip) {
        $r = $f[$ip] ?? ['count' => 0, 'time' => 0];
        if (time() - $r['time'] > LOGIN_LOCK_MIN * 60) $r['count'] = 0;
        $r['count']++;
        $r['time'] = time();
        $f[$ip] = $r;
    });
}

function login_clear(string $ip): void
{
    update_data('login_fail', function (&$f) use ($ip) { unset($f[$ip]); });
}

/** 画面上部に出す1回きりのメッセージ */
function flash(?string $msg = null, string $type = 'ok')
{
    start_session();
    if ($msg !== null) {
        $_SESSION['flash'] = [$type, $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/* ------------------------------------------------------------
 * 画像アップロード
 * ---------------------------------------------------------- */
/**
 * 1つのファイルを保存して、保存先のパス（uploads/...）を返す。
 * $file は $_FILES['xxx'] の形（複数アップロードの1件分も可）。
 */
function save_upload(array $file, string $sub): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $msg = [
            UPLOAD_ERR_INI_SIZE  => 'ファイルが大きすぎます',
            UPLOAD_ERR_FORM_SIZE => 'ファイルが大きすぎます',
            UPLOAD_ERR_PARTIAL   => '途中で止まりました。もう一度お試しください',
            UPLOAD_ERR_NO_FILE   => 'ファイルが選ばれていません',
        ][$file['error']] ?? 'アップロードに失敗しました';
        throw new RuntimeException($msg);
    }
    if ($file['size'] > UPLOAD_MAX_MB * 1024 * 1024) {
        throw new RuntimeException('画像は ' . UPLOAD_MAX_MB . 'MB 以下にしてください');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime]) || !@getimagesize($file['tmp_name'])) {
        throw new RuntimeException('JPG・PNG・GIF・WebP の画像を選んでください');
    }
    $rel = 'uploads/' . $sub . '/' . date('Y/m');
    $dir = ROOT_DIR . '/' . $rel;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('画像を保存できませんでした');
    }
    shrink_image($dir . '/' . $name, $mime);
    return $rel . '/' . $name;
}

/** スマホで撮った大きな写真などを、表示に十分な大きさまで縮める（GIFはそのまま） */
function shrink_image(string $path, string $mime): void
{
    if (!function_exists('imagecreatetruecolor') || $mime === 'image/gif') return;
    [$w, $h] = getimagesize($path) ?: [0, 0];
    $max = IMAGE_MAX_PX;
    if ($w <= $max && $h <= $max) return;
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($path),
        'image/png'  => @imagecreatefrompng($path),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default      => false,
    };
    if (!$src) return;
    $r = min($max / $w, $max / $h);
    $nw = (int)round($w * $r);
    $nh = (int)round($h * $r);
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    match ($mime) {
        'image/jpeg' => imagejpeg($dst, $path, 85),
        'image/png'  => imagepng($dst, $path, 8),
        'image/webp' => imagewebp($dst, $path, 85),
    };
    imagedestroy($src);
    imagedestroy($dst);
}

/** name="xxx[]" の複数ファイルを1件ずつの形に並べ直す */
function files_list(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f['name'])) return $f && $f['error'] !== UPLOAD_ERR_NO_FILE ? [$f] : [];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = [
            'name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i], 'size' => $f['size'][$i],
        ];
    }
    return $out;
}

/** 自分でアップロードした画像だけ消す（旧サイトの画像には触らない） */
function delete_upload(?string $path): void
{
    if (!$path || !str_starts_with($path, 'uploads/') || str_contains($path, '..')) return;
    $f = ROOT_DIR . '/' . $path;
    if (is_file($f)) @unlink($f);
}
