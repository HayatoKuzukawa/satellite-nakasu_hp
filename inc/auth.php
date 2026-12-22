<?php
/**
 * 管理画面のログイン・ID・パスワード・ログイン記録・国外からの接続の制限
 *
 * ID は data/users.json に保存する（GitHub には上げない）。
 * data/users.json が無いときだけ、inc/config.local.php の ADMIN_USERS から管理者を作る。
 * → パスワードを忘れて入れなくなったときは、data/users.json を消せば config.local.php の内容に戻る。
 */
declare(strict_types=1);

const ROLES = [
    'admin'  => '管理者',     // すべて＋ID の管理・ログイン記録
    'editor' => '担当者',     // お知らせ・スライド・開催スケジュールの更新
];

/* ------------------------------------------------------------
 * ID（data/users.json）
 * ---------------------------------------------------------- */
function users(): array
{
    $u = load_data('users');
    if (!$u && !is_file(data_file('users')) && ADMIN_USERS) {
        // はじめて：config.local.php の ID を管理者として登録する
        $u = update_data('users', function (&$data) {
            if (!$data) {
                foreach (ADMIN_USERS as $id => $hash) {
                    $data[$id] = new_user_row((string)$id, '管理者', 'admin', (string)$hash);
                }
            }
            return $data;
        });
    }
    return $u;
}

function find_user(string $id): ?array
{
    return users()[$id] ?? null;
}

function new_user_row(string $id, string $name, string $role, string $hash, bool $must_change = false): array
{
    return [
        'id' => $id, 'name' => $name, 'role' => $role, 'hash' => $hash, 'active' => true,
        'must_change' => $must_change, 'pw_ver' => 1,
        'created' => date('Y-m-d H:i:s'), 'pw_changed' => date('Y-m-d H:i:s'), 'last_login' => '',
    ];
}

/** ID の決まり：半角の英小文字・数字・「-」「_」で 3〜20 文字 */
function valid_user_id(string $id): bool
{
    return (bool)preg_match('/^[a-z0-9][a-z0-9_-]{2,19}$/', $id);
}

/**
 * パスワードの決まり。問題があれば理由の一覧を返す（空なら合格）
 *  8文字以上・英大文字・英小文字・数字・記号をそれぞれ1つ以上・ID をそのまま含まない
 */
function password_problems(string $pw, string $id = ''): array
{
    $p = [];
    if (strlen($pw) < PASSWORD_MIN) $p[] = PASSWORD_MIN . '文字以上にしてください';
    if (strlen($pw) > 64) $p[] = '64文字以内にしてください';
    if (!preg_match('/[a-z]/', $pw)) $p[] = '英小文字（a〜z）を入れてください';
    if (!preg_match('/[A-Z]/', $pw)) $p[] = '英大文字（A〜Z）を入れてください';
    if (!preg_match('/[0-9]/', $pw)) $p[] = '数字（0〜9）を入れてください';
    if (!preg_match('/[!-\/:-@\[-`{-~]/', $pw)) $p[] = '記号（! # $ % & など）を入れてください';
    if (preg_match('/[^\x21-\x7e]/', $pw)) $p[] = '半角の英数字と記号だけにしてください（空白・全角は使えません）';
    if ($id !== '' && stripos($pw, $id) !== false) $p[] = 'ID と同じ文字の並びを入れないでください';
    return $p;
}

/** 決まりを満たすパスワードを作る（紛らわしい文字 0 O 1 l I は使わない） */
function generate_password(int $len = 14): string
{
    $sets = ['abcdefghijkmnopqrstuvwxyz', 'ABCDEFGHJKLMNPQRSTUVWXYZ', '23456789', '!#$%&*+-=?@'];
    $chars = [];
    foreach ($sets as $s) $chars[] = $s[random_int(0, strlen($s) - 1)];
    $all = implode('', $sets);
    while (count($chars) < $len) $chars[] = $all[random_int(0, strlen($all) - 1)];
    for ($i = count($chars) - 1; $i > 0; $i--) {   // 並びを混ぜる
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }
    return implode('', $chars);
}

function active_admin_count(array $users): int
{
    return count(array_filter($users, fn($u) => $u['role'] === 'admin' && $u['active']));
}

/* ------------------------------------------------------------
 * ログインの状態
 * ---------------------------------------------------------- */
function logout_now(): void
{
    start_session();
    $_SESSION = [];
    session_destroy();
}

/**
 * ログインしている人を返す。していなければログイン画面へ。
 * $role = 'admin' のときは管理者だけ通す。
 * パスワードを変えなければいけない人は、パスワードの画面にしか入れない。
 */
function require_login(?string $role = null): array
{
    require_allowed_place();
    start_session();
    $id = (string)($_SESSION['user'] ?? '');
    $u  = $id !== '' ? find_user($id) : null;
    // ID が止められた・消された・別の場所でパスワードが変わった → ログアウト
    if (!$u || !$u['active'] || (int)($_SESSION['pw_ver'] ?? 0) !== (int)$u['pw_ver']) {
        if ($id !== '') logout_now();
        redirect(url('admin/login.php'));
    }
    if (time() - ($_SESSION['last'] ?? 0) > SESSION_IDLE_MIN * 60) {
        logout_now();
        redirect(url('admin/login.php?timeout=1'));
    }
    $_SESSION['last'] = time();
    if ($u['must_change'] && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'password.php') {
        redirect(url('admin/password.php'));
    }
    if ($role === 'admin' && $u['role'] !== 'admin') {
        flash('この画面は管理者だけが使えます。', 'err');
        redirect(url('admin/'));
    }
    return $u;
}

/** お知らせのプレビューなど、ログインしているかどうかだけ知りたいとき（画面は移らない） */
function current_user(): ?array
{
    start_session();
    $id = (string)($_SESSION['user'] ?? '');
    if ($id === '' || time() - ($_SESSION['last'] ?? 0) > SESSION_IDLE_MIN * 60) return null;
    $u = find_user($id);
    if (!$u || !$u['active'] || (int)($_SESSION['pw_ver'] ?? 0) !== (int)$u['pw_ver']) return null;
    return $u;
}

/**
 * ID とパスワードを確かめてログインする。
 * 結果：'ok' / 'fail' / 'locked' / 'disabled'
 */
function try_login(string $id, string $pw): string
{
    $ip = client_ip();
    if (login_locked($ip, $id)) return 'locked';
    $u = find_user($id);
    // 無い ID でも同じだけ時間をかけて、ID があるかどうかを分からなくする
    static $dummy = null;
    $dummy ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    $ok = password_verify($pw, $u['hash'] ?? $dummy);
    if (!$u || !$ok) {
        usleep(400000);
        login_fail($ip, $id);
        return login_locked($ip, $id) ? 'locked' : 'fail';
    }
    if (!$u['active']) return 'disabled';
    login_clear($ip, $id);
    update_data('users', function (&$all) use ($id, $pw) {
        $all[$id]['last_login'] = date('Y-m-d H:i:s');
        if (password_needs_rehash($all[$id]['hash'], PASSWORD_DEFAULT)) $all[$id]['hash'] = password_hash($pw, PASSWORD_DEFAULT);
    });
    start_session();
    session_regenerate_id(true);
    $_SESSION['user']   = $id;
    $_SESSION['pw_ver'] = (int)$u['pw_ver'];
    $_SESSION['last']   = time();
    // 前回のパスワードが今の決まりに合わないときも、変えてもらう
    if (password_problems($pw, $id)) {
        update_data('users', function (&$all) use ($id) { $all[$id]['must_change'] = true; });
    }
    return 'ok';
}

/* ------------------------------------------------------------
 * ログインの失敗が続いたら止める（つなぐ場所ごと・ID ごと）
 * ---------------------------------------------------------- */
function fail_keys(string $ip, string $id): array
{
    $k = ['ip:' . $ip];
    if ($id !== '') $k[] = 'id:' . mb_strtolower(mb_substr($id, 0, 40));
    return $k;
}

/** 止まっていれば残りの分数、止まっていなければ 0 */
function login_locked(string $ip, string $id = ''): int
{
    $f = load_data('login_fail');
    $left = 0;
    foreach (fail_keys($ip, $id) as $k) {
        $r = $f[$k] ?? null;
        if ($r && $r['count'] >= LOGIN_MAX_FAIL && time() - $r['time'] < LOGIN_LOCK_MIN * 60) {
            $left = max($left, (int)ceil((LOGIN_LOCK_MIN * 60 - (time() - $r['time'])) / 60));
        }
    }
    return $left;
}

function login_fail(string $ip, string $id): void
{
    update_data('login_fail', function (&$f) use ($ip, $id) {
        foreach (fail_keys($ip, $id) as $k) {
            $r = $f[$k] ?? ['count' => 0, 'time' => 0];
            if (time() - $r['time'] > LOGIN_LOCK_MIN * 60) $r['count'] = 0;
            $r['count']++;
            $r['time'] = time();
            $f[$k] = $r;
        }
        // 古い記録は捨てる
        foreach ($f as $k => $r) if (time() - ($r['time'] ?? 0) > 86400) unset($f[$k]);
    });
}

function login_clear(string $ip, string $id): void
{
    update_data('login_fail', function (&$f) use ($ip, $id) {
        foreach (fail_keys($ip, $id) as $k) unset($f[$k]);
    });
}

/* ------------------------------------------------------------
 * ログインの記録（data/logs/login-YYYY-MM.log に1行ずつ）
 * ---------------------------------------------------------- */
const LOG_RESULTS = [
    'ok'       => 'ログイン',
    'fail'     => '失敗',
    'locked'   => '一時停止中',
    'disabled' => '停止中のID',
    'blocked'  => '国外のため拒否',
    'logout'   => 'ログアウト',
    'password' => 'パスワード変更',
    'user'     => 'ID の変更',
];

function log_dir(): string
{
    return DATA_DIR . '/logs';
}

function write_log(string $result, string $id, string $note = ''): void
{
    $dir = log_dir();
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $ip = client_ip();
    $row = [
        't'       => date('Y-m-d H:i:s'),
        'result'  => $result,
        'id'      => mb_substr($id, 0, 40),
        'ip'      => $ip,
        'country' => ip_country($ip),
        'ua'      => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300),
        'note'    => mb_substr($note, 0, 200),
    ];
    file_put_contents($dir . '/login-' . date('Y-m') . '.log', json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
    // LOG_KEEP_MONTHS か月より古い記録は消す
    $files = glob($dir . '/login-*.log') ?: [];
    sort($files);
    while (count($files) > LOG_KEEP_MONTHS) @unlink(array_shift($files));
}

/** 記録のある月（新しい順） */
function log_months(): array
{
    $m = [];
    foreach (glob(log_dir() . '/login-*.log') ?: [] as $f) {
        if (preg_match('/login-(\d{4}-\d{2})\.log$/', $f, $x)) $m[] = $x[1];
    }
    rsort($m);
    return $m;
}

function read_log(string $ym): array
{
    $f = log_dir() . '/login-' . $ym . '.log';
    if (!preg_match('/^\d{4}-\d{2}$/', $ym) || !is_file($f)) return [];
    $rows = [];
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $r = json_decode($line, true);
        if (is_array($r)) $rows[] = $r;
    }
    return array_reverse($rows);   // 新しい順
}

/** ブラウザの名前をざっくり（記録の一覧を読みやすくするため） */
function ua_label(string $ua): string
{
    $os = match (true) {
        str_contains($ua, 'iPhone') => 'iPhone', str_contains($ua, 'iPad') => 'iPad',
        str_contains($ua, 'Android') => 'Android', str_contains($ua, 'Windows') => 'Windows',
        str_contains($ua, 'Mac OS') => 'Mac', default => '',
    };
    $br = match (true) {
        str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'Chrome/') => 'Chrome',
        str_contains($ua, 'Firefox/') => 'Firefox', str_contains($ua, 'Safari/') => 'Safari',
        $ua === '' => '', default => 'その他',
    };
    return trim($os . ' ' . $br) ?: '不明';
}

/* ------------------------------------------------------------
 * 国外からの接続の制限
 *  日本の IP アドレスの一覧（APNIC が公開しているもの）で判定する。
 *  一覧は管理画面の「ログイン記録」から更新できる（tools/update_jp_ip.php でも可）。
 * ---------------------------------------------------------- */
function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '');
}

function jp_list_file(): string
{
    return DATA_DIR . '/geo/jp_ip.json';
}

/** 日本の IP の一覧：['v4' => [[開始, 終了], ...], 'v6' => [[開始16進, 終了16進], ...], 'updated' => ...] */
function jp_ip_list(): ?array
{
    static $list = false;
    if ($list === false) {
        $f = jp_list_file();
        $list = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
        if (!is_array($list) || empty($list['v4'])) $list = null;
    }
    return $list;
}

function is_local_ip(string $ip): bool
{
    return $ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
        && filter_var($ip, FILTER_VALIDATE_IP) !== false;
}

/** 'JP' / 'LOCAL'（社内・手元のパソコン）/ '国外' / '不明'（一覧がまだ無い） */
function ip_country(string $ip): string
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) return '不明';
    if (is_local_ip($ip)) return 'LOCAL';
    $list = jp_ip_list();
    if (!$list) return '不明';
    $bin = inet_pton($ip);
    if ($bin === false) return '不明';
    $ranges = strlen($bin) === 4 ? $list['v4'] : ($list['v6'] ?? []);
    $key = strlen($bin) === 4 ? unpack('N', $bin)[1] : bin2hex($bin);
    // 開始の小さい順に並んだ一覧を二分探索
    $lo = 0;
    $hi = count($ranges) - 1;
    while ($lo <= $hi) {
        $mid = intdiv($lo + $hi, 2);
        [$a, $b] = $ranges[$mid];
        if (strlen($bin) === 4) {
            $cmpA = $key <=> (int)$a;
            $cmpB = $key <=> (int)$b;
        } else {
            $cmpA = strcmp($key, $a);
            $cmpB = strcmp($key, $b);
        }
        if ($cmpA < 0) $hi = $mid - 1;
        elseif ($cmpB > 0) $lo = $mid + 1;
        else return 'JP';
    }
    return '国外';
}

/** 管理画面を開いてよい場所か */
function place_allowed(string $ip): bool
{
    if (!ADMIN_JAPAN_ONLY) return true;
    if (in_array($ip, ADMIN_ALLOW_IPS, true)) return true;
    $c = ip_country($ip);
    return $c === 'JP' || $c === 'LOCAL' || $c === '不明';   // 一覧がまだ無いときは止めない（ホームに注意を出す）
}

function require_allowed_place(): void
{
    $ip = client_ip();
    if (place_allowed($ip)) return;
    static $logged = false;
    if (!$logged) {
        $logged = true;
        write_log('blocked', (string)($_POST['id'] ?? ''), (string)($_SERVER['REQUEST_URI'] ?? ''));
    }
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8"><meta name="robots" content="noindex"><title>ご利用いただけません</title></head>'
        . '<body style="font-family:sans-serif;text-align:center;padding:60px 16px"><h1 style="font-size:20px">この管理画面は日本国内からのみご利用いただけます</h1>'
        . '<p>This page is available only from Japan.</p></body></html>';
    exit;
}

/**
 * APNIC の公開データから日本の IP の一覧を作り直す。
 * 成功したら件数の文字列、失敗したら例外。
 */
function update_jp_ip_list(): string
{
    $url = 'https://ftp.apnic.net/stats/apnic/delegated-apnic-latest';
    $ctx = stream_context_create(['http' => ['timeout' => 60, 'user_agent' => 'satellite-nakasu-admin']]);
    $fp = @fopen($url, 'r', false, $ctx);
    if (!$fp) throw new RuntimeException('APNIC のデータを取りに行けませんでした（サーバーから外へつなげない設定かもしれません）');
    $v4 = $v6 = [];
    while (($line = fgets($fp)) !== false) {
        // apnic|JP|ipv4|1.0.16.0|4096|20110412|allocated
        if (strncmp($line, 'apnic|JP|ip', 11) !== 0) continue;
        $c = explode('|', trim($line));
        if (count($c) < 7 || !in_array($c[6], ['allocated', 'assigned'], true)) continue;
        if ($c[2] === 'ipv4') {
            $start = ip2long($c[3]);
            if ($start === false) continue;
            $v4[] = [$start, $start + (int)$c[4] - 1];
        } elseif ($c[2] === 'ipv6') {
            $bin = inet_pton($c[3]);
            $len = (int)$c[4];
            if ($bin === false || $len < 1 || $len > 128) continue;
            $end = $bin;
            for ($bit = $len; $bit < 128; $bit++) {
                $byte = intdiv($bit, 8);
                $end[$byte] = chr(ord($end[$byte]) | (0x80 >> ($bit % 8)));
            }
            $v6[] = [bin2hex($bin), bin2hex($end)];
        }
    }
    fclose($fp);
    if (count($v4) < 1000) throw new RuntimeException('受け取ったデータが少なすぎるため、更新をやめました');
    usort($v4, fn($a, $b) => $a[0] <=> $b[0]);
    usort($v6, fn($a, $b) => strcmp($a[0], $b[0]));
    $dir = dirname(jp_list_file());
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $tmp = jp_list_file() . '.tmp';
    file_put_contents($tmp, json_encode(['updated' => date('Y-m-d H:i:s'), 'v4' => $v4, 'v6' => $v6]));
    rename($tmp, jp_list_file());
    return 'IPv4 ' . number_format(count($v4)) . '件・IPv6 ' . number_format(count($v6)) . '件';
}

/** パスワードの決まりの一覧（入力に合わせて JS で印が付く） */
function pw_rules_html(): string
{
    $rules = [
        'len'   => PASSWORD_MIN . '文字以上',
        'lower' => '英小文字（a〜z）',
        'upper' => '英大文字（A〜Z）',
        'digit' => '数字（0〜9）',
        'sym'   => '記号（! # $ % & など）',
        'noid'  => 'ID を含まない',
    ];
    $li = '';
    foreach ($rules as $k => $label) $li .= '<li data-rule="' . $k . '">' . ico('check') . h($label) . '</li>';
    return '<ul class="a-pw-rules js-pw-rules" aria-label="パスワードの決まり">' . $li . '</ul>';
}
