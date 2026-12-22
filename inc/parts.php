<?php
/** 公開ページで何度も使う部品 */

function section_title(string $en, string $ja, string $tag = 'h2'): string
{
    return '<' . $tag . ' class="sec-title"><span class="sec-title__en">' . h($en) . '</span><span class="sec-title__ja">' . h($ja) . '</span></' . $tag . '>';
}

function cat_badge(string $cat): string
{
    $c = NEWS_CATS[$cat] ?? null;
    return $c ? '<span class="badge badge--' . h($cat) . '">' . h($c['venue']) . '</span>' : '';
}

function type_badge(string $type): string
{
    $t = NEWS_TYPES[$type] ?? null;
    return $t ? '<span class="badge badge--type badge--' . h($type) . '">' . h($t) . '</span>' : '';
}

/** お知らせの一覧（行の並び） */
/** お知らせの一覧。$show_cat を false にすると施設の札を出さない（施設のページ用） */
function news_list(array $rows, bool $show_excerpt = false, bool $show_cat = true): string
{
    if (!$rows) return '<p class="news-empty">お知らせはまだありません。</p>';
    ob_start(); ?>
    <ul class="news-list">
      <?php foreach ($rows as $n): $thumb = $show_excerpt ? news_thumb($n) : ''; ?>
      <li>
        <a class="news-item<?= $thumb ? ' has-thumb' : '' ?>" href="<?= h(news_url($n)) ?>">
          <?php if ($thumb): ?>
          <span class="news-item__thumb"><img src="<?= h($thumb) ?>" alt="" loading="lazy"></span>
          <?php endif; ?>
          <span class="news-item__meta">
            <time datetime="<?= h($n['date']) ?>"><?= h(fmt_date($n['date'])) ?></time>
            <?= $show_cat ? cat_badge($n['cat']) : '' ?><?= type_badge($n['type'] ?? '') ?>
          </span>
          <span class="news-item__title"><?= h($n['title']) ?></span>
          <?php if ($show_excerpt && ($ex = news_excerpt($n))): ?>
          <span class="news-item__excerpt"><?= h($ex) ?></span>
          <?php endif; ?>
          <span class="news-item__arrow"><?= ico('arrow') ?></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php return ob_get_clean();
}

/** 新しいお知らせか（NEW の印） */
function is_new_news(array $n): bool
{
    $t = strtotime($n['date']);
    return $t && $t >= strtotime(today()) - NEW_DAYS * 86400;
}

/** お知らせのカード（画像付き・3列） */
function news_cards(array $rows): string
{
    if (!$rows) return '<p class="news-empty">お知らせはまだありません。</p>';
    ob_start(); ?>
    <ul class="news-cards">
      <?php foreach ($rows as $n): $thumb = news_thumb($n); ?>
      <li>
        <a class="news-card reveal" href="<?= h(news_url($n)) ?>">
          <span class="news-card__img">
            <?php if ($thumb): ?><img src="<?= h($thumb) ?>" alt="" loading="lazy"><?php else: ?><img class="news-card__noimg" src="<?= h(legacy('2024/02/Logo.svg')) ?>" alt=""><?php endif; ?>
            <?php if (is_new_news($n)): ?><span class="news-card__new">NEW</span><?php endif; ?>
          </span>
          <span class="news-card__body">
            <span class="news-card__meta">
              <time datetime="<?= h($n['date']) ?>"><?= h(fmt_date($n['date'])) ?></time>
              <?= cat_badge($n['cat']) ?><?= type_badge($n['type'] ?? '') ?>
            </span>
            <span class="news-card__title"><?= h($n['title']) ?></span>
          </span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php return ob_get_clean();
}

/** Instagram への入り口 */
function instagram_banner(): string
{
    return '<a class="insta-banner reveal" href="' . h(INSTAGRAM_URL) . '" target="_blank" rel="noopener">'
        . '<span class="insta-banner__ico">' . ico('instagram') . '</span>'
        . '<span class="insta-banner__text"><b>Instagram でも発信中</b><small>イベントの様子や最新情報をお届けしています　@st_nakasu_official</small></span>'
        . '<span class="insta-banner__go">フォローする' . ico('external') . '</span></a>';
}

/** SNS のボタン列（フッター・トップ用） */
function sns_links(string $class = 'sns'): string
{
    $out = '<ul class="' . h($class) . '">';
    foreach (SNS_LINKS as $key => [$name, $href]) {
        if (!$href) continue;
        $out .= '<li><a class="sns__' . h($key) . '" href="' . h($href) . '" target="_blank" rel="noopener">'
            . ico($key) . '<span>' . h($name) . '</span><span class="sr">（新しいタブで開きます）</span></a></li>';
    }
    return $out . '</ul>';
}

/** 1か月分のスケジュール画像 */
function schedule_imgs(array $m): string
{
    $out = '<div class="schedule-card__imgs">';
    foreach ($m['images'] as $img) {
        $out .= '<a href="' . h(img_url($img['image'])) . '" class="js-zoom" data-caption="' . h($img['alt'] ?? '') . '">'
            . '<img src="' . h(img_url($img['image'])) . '" alt="' . h($img['alt'] ?? '') . '" loading="lazy"></a>';
    }
    return $out . '</div>';
}

/** 1か月に画像が2枚以上あるとき：前半・後半などを切り替えて1枚ずつ見せる（切り替えは画像の下）。今日に合う方を最初に開く */
function schedule_halves(string $id, array $m): string
{
    $imgs = $m['images'];
    if (count($imgs) < 2) return schedule_imgs($m);
    usort($imgs, fn($a, $b) => ($a['from'] ?? 1) <=> ($b['from'] ?? 1));
    $mon  = (int)substr($m['month'], 5, 2);
    $last = (int)date('t', strtotime($m['month'] . '-01'));
    $now  = strtotime(today());
    // 今月なら今日の日付を含む画像、先の月なら1枚目
    $open = 0;
    if (date('Y-m', $now) === $m['month']) {
        foreach ($imgs as $i => $img) if (($img['from'] ?? 1) <= (int)date('j', $now)) $open = $i;
    }
    ob_start(); ?>
    <?php foreach ($imgs as $i => $img): ?>
    <div class="half-panel" role="tabpanel" id="<?= h($id) ?>-h<?= $i ?>" aria-labelledby="<?= h($id) ?>-h<?= $i ?>-tab"<?= $i === $open ? '' : ' hidden' ?>>
      <?= schedule_imgs(['images' => [$img]]) ?>
    </div>
    <?php endforeach; ?>
    <div class="half-tabs half-tabs--below js-tabs" role="tablist" aria-label="<?= h(month_label($m['month'])) ?>の期間">
      <?php foreach ($imgs as $i => $img):
        $from = (int)($img['from'] ?? 1);
        $to   = isset($imgs[$i + 1]) ? (int)($imgs[$i + 1]['from'] ?? 1) - 1 : $last; ?>
      <button type="button" role="tab" id="<?= h($id) ?>-h<?= $i ?>-tab" aria-controls="<?= h($id) ?>-h<?= $i ?>" aria-selected="<?= $i === $open ? 'true' : 'false' ?>">
        <b><?= h(($img['label'] ?? '') !== '' ? $img['label'] : ($i + 1) . '枚目') ?></b><small><?= $mon ?>/<?= $from ?>〜<?= $to ?></small>
      </button>
      <?php endforeach; ?>
    </div>
    <?php return ob_get_clean();
}

/** トップの開催スケジュール：施設ごとのカード。月はタブで切り替え（今月から SCHEDULE_TOP_MONTHS か月分） */
function schedule_block(string $key, bool $with_link = true): string
{
    $v = schedule_venue($key);
    $months = schedule_months($key, SCHEDULE_TOP_MONTHS);
    ob_start(); ?>
    <div class="schedule-card">
      <h3 class="schedule-card__title"><?= h($v['title']) ?></h3>
      <?php if (!$months): ?>
      <p class="news-empty">スケジュールは準備中です。</p>
      <?php else: ?>
      <?php if (count($months) > 1): ?>
      <div class="month-tabs js-tabs" role="tablist" aria-label="<?= h($v['title']) ?>の月">
        <?php foreach ($months as $i => $m): ?>
        <button type="button" role="tab" id="sch-<?= h($key) ?>-tab-<?= $i ?>" aria-controls="sch-<?= h($key) ?>-<?= $i ?>" aria-selected="<?= $i ? 'false' : 'true' ?>"><?= h(month_label($m['month'])) ?></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php foreach ($months as $i => $m): ?>
      <div class="month-panel" role="<?= count($months) > 1 ? 'tabpanel' : 'group' ?>" id="sch-<?= h($key) ?>-<?= $i ?>"<?= count($months) > 1 ? ' aria-labelledby="sch-' . h($key) . '-tab-' . $i . '"' : ' aria-label="' . h(month_label($m['month'])) . '"' ?><?= $i ? ' hidden' : '' ?>>
        <?php if (count($months) === 1): ?><p class="month-one"><?= h(month_label($m['month'])) ?></p><?php endif; ?>
        <?= schedule_halves('sch-' . $key . '-' . $i, $m) ?>
      </div>
      <?php endforeach; ?>
      <p class="schedule-card__hint"><?= ico('search') ?>画像を押すと大きく表示します</p>
      <?php endif; ?>
      <?php if ($with_link && !empty($v['link'])): $ext = str_starts_with($v['link'], 'http'); ?>
      <a class="btn" href="<?= h($ext ? $v['link'] : url($v['link'])) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>><?= h($v['title']) ?>のページへ<?= ico($ext ? 'external' : 'arrow') ?></a>
      <?php endif; ?>
    </div>
    <?php return ob_get_clean();
}

/** 詳細ページの開催スケジュール：月ごとのカードを並べる。3か月分あるときは横スライド */
function schedule_page(string $key): string
{
    $months = schedule_months($key, SCHEDULE_PAGE_MONTHS);
    if (!$months) return '<p class="news-empty">スケジュールは準備中です。</p>';
    $slide = count($months) >= 3;
    ob_start(); ?>
    <div class="sch-months<?= $slide ? ' sch-months--slide js-hscroll' : ' sch-months--' . count($months) ?>">
      <?php if ($slide): ?><div class="sch-months__track"><?php endif; ?>
      <?php foreach ($months as $i => $m): ?>
      <section class="schedule-card sch-month" aria-label="<?= h(month_label($m['month'])) ?>">
        <h3 class="sch-month__title"><?php if ($i === 0): ?><span class="sch-month__now">今月</span><?php endif; ?><?= h(month_label($m['month'])) ?></h3>
        <?= schedule_imgs($m) ?>
      </section>
      <?php endforeach; ?>
      <?php if ($slide): ?>
      </div>
      <button class="hs-btn hs-btn--prev" type="button" aria-label="前の月"><?= ico('left') ?></button>
      <button class="hs-btn hs-btn--next" type="button" aria-label="次の月"><?= ico('right') ?></button>
      <div class="hs-dots" aria-hidden="true"><?php foreach ($months as $i => $m): ?><span<?= $i ? '' : ' class="is-on"' ?>></span><?php endforeach; ?></div>
      <?php endif; ?>
    </div>
    <p class="schedule-card__hint"><?= ico('search') ?>画像を押すと大きく表示します<?= $slide ? '　／　横にスライドすると先の月が見られます' : '' ?></p>
    <?php return ob_get_clean();
}
