<?php
require_once __DIR__ . '/inc/functions.php';

// 旧サイト（WordPress）のURLで来たら、新しいページへ転送する（data/redirects.json）
$req = rtrim(urldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH)), '/');
$base = rtrim(BASE_URL, '/');
if ($base !== '' && str_starts_with($req, $base)) $req = substr($req, strlen($base));
$map = load_data('redirects');
if ($req !== '' && isset($map[$req])) {
    header('Location: ' . url($map[$req]), true, 301);
    exit;
}

if (!headers_sent()) http_response_code(404);

$current    = '';
$page_title = 'ページが見つかりません';
require __DIR__ . '/inc/header.php';
?>
<section class="sec sec--first">
  <div class="wrap wrap--narrow center">
    <?= section_title('404', 'ページが見つかりません', 'h1') ?>
    <p>お探しのページは移動したか、公開が終わった可能性があります。</p>
    <p>
      <a class="btn" href="<?= h(url('')) ?>">トップページへ<?= ico('arrow') ?></a>
      <a class="btn btn--sub" href="<?= h(url('news/')) ?>">お知らせの一覧へ<?= ico('arrow') ?></a>
    </p>
  </div>
</section>
<?php require __DIR__ . '/inc/footer.php'; ?>
