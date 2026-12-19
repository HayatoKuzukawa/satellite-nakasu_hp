<?php
/**
 * 今のWordPressサイトから、お知らせをまとめて取り込む道具
 *
 *   php tools/import_wordpress.php          … 取り込み内容を確認するだけ（保存しない）
 *   php tools/import_wordpress.php --save   … data/news.json と data/redirects.json に保存
 *
 * ・本文は「文章＋画像」の形にそろえます（太字は **〜**、YouTube は URL 1行）
 * ・画像は旧サイトの場所を指したまま（wp:年/月/ファイル名）。wp-content/uploads を残せばそのまま表示されます
 * ・旧サイトの記事URL → 新しいURL の転送表も作ります
 * ・本番切り替えの直前にもう一度流せば、最新の記事まで移せます（管理画面で書いた記事は消えるので注意）
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('コマンドラインから実行してください');
}
require dirname(__DIR__) . '/inc/functions.php';

$src  = rtrim(SITE_URL, '/');
$save = in_array('--save', $argv, true);

function fetch(string $url): string
{
    $ctx = stream_context_create(['http' => ['timeout' => 30, 'header' => "User-Agent: site-migration\r\n"]]);
    $s = @file_get_contents($url, false, $ctx);
    if ($s === false) {
        fwrite(STDERR, "取得できませんでした: $url\n");
        exit(1);
    }
    return $s;
}

// ---------- 1. 分類 ----------
$catMap = [];
foreach (json_decode(fetch("$src/wp-json/wp/v2/categories?per_page=100&_fields=id,name"), true) as $c) {
    $catMap[$c['id']] = match ($c['name']) {
        'けいりん・オートレース' => 'keirin',
        '競馬' => 'keiba',
        'ポーカー' => 'poker',
        default => null,
    };
}

// ---------- 2. 一覧ページから「イベント／お知らせ」の札を拾う（APIに出ないため） ----------
$typeByTitle = [];
$list = fetch("$src/news/");
if (preg_match_all('#<p class="__type_post">\s*<span>([^<]+)</span>.*?<p class="__title_post">([^<]+)</p>#su', $list, $m, PREG_SET_ORDER)) {
    foreach ($m as $x) $typeByTitle[html_entity_decode(trim($x[2]))] = trim($x[1]) === 'イベント' ? 'event' : 'info';
}

// ---------- 3. 記事をすべて取得 ----------
$posts = [];
for ($page = 1; ; $page++) {
    $json = fetch("$src/wp-json/wp/v2/posts?per_page=100&page=$page&_fields=id,date,link,title,content,categories,status");
    $rows = json_decode($json, true);
    if (!$rows) break;
    array_push($posts, ...$rows);
    if (count($rows) < 100) break;
}

/** 旧サイトの画像URL → wp:年/月/元の大きさのファイル名 */
function wp_image(string $url): string
{
    $url = html_entity_decode($url);
    $url = preg_replace('#-\d+x\d+(\.\w+)$#', '$1', $url);   // 縮小版 → 元画像
    if (preg_match('#/wp-content/uploads/(.+)$#', $url, $m)) return 'wp:' . rawurldecode($m[1]);
    return $url;
}

/** WordPress の本文HTML → 文章と画像 */
function convert(string $html): array
{
    $images = [];
    $html = preg_replace_callback('#<img[^>]+src="([^"]+)"[^>]*>#u', function ($m) use (&$images) {
        $images[] = wp_image($m[1]);
        return '';
    }, $html);
    // YouTube の埋め込み → URL 1行
    $html = preg_replace('#<iframe[^>]+src="https://www\.youtube\.com/embed/([\w-]+)[^"]*"[^>]*></iframe>#u', "\n\nhttps://www.youtube.com/watch?v=$1\n\n", $html);
    $html = preg_replace('#<(style|script)[\s\S]*?</\1>#u', '', $html);
    $html = preg_replace('#<strong>(.*?)</strong>#su', '**$1**', $html);
    $html = preg_replace_callback('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#su', function ($m) {
        $t = trim(strip_tags($m[2]));
        return ($t === '' || $t === $m[1]) ? $m[1] : $t . '（' . $m[1] . '）';
    }, $html);
    $html = preg_replace('#<br\s*/?>#u', "\n", $html);
    $html = preg_replace('#</(p|h\d|li|div|figure)>#u', "\n\n", $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\*\*\s*\*\*/u', '', $text);               // 空の太字
    $lines = array_map('trim', explode("\n", $text));
    $text = preg_replace("/\n{3,}/u", "\n\n", implode("\n", $lines));
    return [trim($text), array_values(array_unique($images))];
}

$news = [];
$redirects = [
    '/news'           => 'news/',
    '/access'         => 'access.php',
    '/サテライト中洲' => 'satellite.php',
    '/sample-page'    => '',
];
$eventWords = '/イベント|抽選会|キャンペーン|プレゼント|配布|フェア|大会|祭/u';
foreach ($posts as $p) {
    $title = trim(html_entity_decode($p['title']['rendered'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    [$body, $images] = convert($p['content']['rendered']);
    $cat = 'keirin';
    foreach ($p['categories'] as $cid) {
        if (!empty($catMap[$cid])) { $cat = $catMap[$cid]; break; }
    }
    $news[] = [
        'id'      => (int)$p['id'],
        'date'    => substr($p['date'], 0, 10),
        'cat'     => $cat,
        'type'    => $typeByTitle[$title] ?? (preg_match($eventWords, $title) ? 'event' : 'info'),
        'title'   => $title,
        'body'    => $body,
        'images'  => $images,
        'status'  => 'publish',
        'created' => str_replace('T', ' ', $p['date']),
        'source'  => 'wordpress',
    ];
    $path = rtrim(rawurldecode((string)parse_url($p['link'], PHP_URL_PATH)), '/');
    $redirects[$path] = 'news/detail.php?id=' . (int)$p['id'];
}
sort_news($news);

// ---------- 4. 結果 ----------
$count = array_count_values(array_column($news, 'cat'));
$types = array_count_values(array_column($news, 'type'));
echo "記事: " . count($news) . "件（";
foreach (NEWS_CATS as $k => $c) echo $c['venue'] . ' ' . ($count[$k] ?? 0) . '件 ';
echo "）\n種類: イベント " . ($types['event'] ?? 0) . "件／お知らせ " . ($types['info'] ?? 0) . "件\n";
echo "画像なし: " . count(array_filter($news, fn($n) => !$n['images'])) . "件\n";
echo "転送表: " . count($redirects) . "件\n\n最新3件:\n";
foreach (array_slice($news, 0, 3) as $n) {
    echo "  {$n['date']} [{$n['cat']}/{$n['type']}] {$n['title']}\n";
    echo '    ' . mb_strimwidth(str_replace("\n", ' / ', $n['body']), 0, 120, '…') . "\n";
}

if ($save) {
    write_data('news', $news);
    write_data('redirects', $redirects);
    echo "\n保存しました（data/news.json, data/redirects.json）\n";
} else {
    echo "\n※確認だけです。保存するときは --save を付けてください\n";
}
