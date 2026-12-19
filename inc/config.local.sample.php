<?php
/**
 * このファイルを config.local.php という名前でコピーして、ログイン情報を書きます。
 * config.local.php は GitHub に上げません（.gitignore に入っています）。
 *
 * パスワードのハッシュの作り方：
 *   php -r 'echo password_hash("新しいパスワード", PASSWORD_DEFAULT), PHP_EOL;'
 * 出てきた $2y$... を下に貼り付けます。ID を増やせば複数人で使えます。
 */
define('ADMIN_USERS', [
    'admin' => 'ここにハッシュを貼り付け',
]);
