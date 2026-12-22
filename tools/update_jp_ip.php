<?php
/**
 * 日本の IP アドレスの一覧（管理画面を国内だけにするために使う）を更新する。
 * 管理画面の「ログイン記録」→「一覧を更新する」と同じことを、コマンドで行う。
 * 例）サーバーの cron で月1回： php /path/to/tools/update_jp_ip.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/inc/functions.php';
try {
    echo '更新しました：', update_jp_ip_list(), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, '更新できませんでした：' . $e->getMessage() . PHP_EOL);
    exit(1);
}
