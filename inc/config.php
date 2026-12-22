<?php
/**
 * サイトの設定
 * 本番に置くときは、ここだけ見直せばよいようにしています。
 */

// 公開する場所（ドメイン直下なら '/'、例えば /new/ に置くなら '/new/'）
define('BASE_URL', '/');

// 旧サイト（WordPress）の画像の場所。
// 本番では wp-content/uploads フォルダを残しておけば '/wp-content/uploads/' に変えられます。
define('LEGACY_UPLOADS', 'https://satellite-nakasu.jp/wp-content/uploads/');

// 管理画面の最初の管理者（ID => パスワードのハッシュ）は inc/config.local.php に書きます。
// 2人目からは管理画面の「ID の管理」で増やします（data/users.json に保存。GitHub には上げません）。
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
if (!defined('ADMIN_USERS')) define('ADMIN_USERS', []);   // 未設定ならだれもログインできない

define('SITE_NAME', 'サテライト中洲');
define('SITE_URL', 'https://satellite-nakasu.jp');
define('GUIDANCE_VIDEO', '0-ogn_4g6yU');  // サテライト中洲のページのご案内動画（YouTube の動画ID）
define('INSTAGRAM_URL', 'https://www.instagram.com/st_nakasu_official/');
// SNS（フッターとトップに出す。空にするとその SNS は出ない）
define('SNS_LINKS', [
    'instagram' => ['Instagram', INSTAGRAM_URL],
    'youtube'   => ['YouTube', 'https://www.youtube.com/watch?v=0-ogn_4g6yU'],
    'facebook'  => ['Facebook', 'https://www.facebook.com/satellitenakasu'],
    'x'         => ['X', 'https://x.com/satellitenakasu'],
]);

define('NEWS_PER_PAGE', 10);     // お知らせ一覧の1ページの件数
define('TOP_NEWS_COUNT', 6);     // トップに出すお知らせの件数（カード3列×2段）
define('NEW_DAYS', 7);           // この日数以内のお知らせに「NEW」を付ける
define('SCHEDULE_TOP_MONTHS', 2);   // トップに出す開催スケジュールの月数（今月から）
define('SCHEDULE_PAGE_MONTHS', 3);  // サテライト中洲のページに出す月数（3つのときは横スライド）
define('UPLOAD_MAX_MB', 10);     // アップロードできる画像の大きさ
define('IMAGE_MAX_PX', 1800);    // これより大きい画像は自動で縮小
define('BACKUP_KEEP', 30);       // データの控えを残す数
define('SESSION_IDLE_MIN', 120); // 操作がないと自動ログアウトするまでの分数
define('LOGIN_MAX_FAIL', 5);     // ログイン失敗がこの回数続くと
define('LOGIN_LOCK_MIN', 10);    // この分数だけログインを止める
define('PASSWORD_MIN', 8);       // パスワードの最低文字数（英大文字・英小文字・数字・記号をそれぞれ1つ以上）
define('LOG_KEEP_MONTHS', 24);   // ログインの記録を残す月数
// 管理画面は日本国内からだけ開けるようにする（false にすると制限しない）
if (!defined('ADMIN_JAPAN_ONLY')) define('ADMIN_JAPAN_ONLY', true);
// 国外からでも開けるようにする IP アドレス（出張先など。config.local.php で決めてもよい）
if (!defined('ADMIN_ALLOW_IPS')) define('ADMIN_ALLOW_IPS', []);

define('ROOT_DIR', dirname(__DIR__));
define('DATA_DIR', ROOT_DIR . '/data');
