<?php
/**
 * このファイルを config.local.php という名前でコピーして、ログイン情報を書きます。
 * config.local.php は GitHub に上げません（.gitignore に入っています）。
 *
 * パスワードのハッシュの作り方：
 *   php -r 'echo password_hash("新しいパスワード", PASSWORD_DEFAULT), PHP_EOL;'
 * 出てきた $2y$... を下に貼り付けます。
 * 2人目からの ID は、管理画面の「ID の管理」で増やします（data/users.json に保存）。
 * パスワードは 8文字以上・英大文字・英小文字・数字・記号を入れてください（合わないと、ログイン後に変える画面へ進みます）。
 */
define('ADMIN_USERS', [
    'admin' => 'ここにハッシュを貼り付け',
]);
