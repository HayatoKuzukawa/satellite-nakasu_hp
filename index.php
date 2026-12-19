<?php
require __DIR__ . '/inc/functions.php';

$current = 'home';
$slides  = active_slides();
$all     = published_news();
$tabs    = ['all' => 'すべて'] + array_map(fn($c) => $c['label'], NEWS_CATS);

require __DIR__ . '/inc/header.php';
?>

<?php if ($slides): ?>
<section class="hero" aria-label="おすすめ情報">
  <div class="slider js-slider" data-interval="6000">
    <div class="slider__track">
      <?php foreach ($slides as $i => $s): $link = $s['link'] ?? ''; $ext = str_starts_with($link, 'http'); ?>
      <div class="slider__item" role="group" aria-label="<?= $i + 1 ?> / <?= count($slides) ?>">
        <?php if ($link): ?><a href="<?= h($ext ? $link : url($link)) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>><?php endif; ?>
          <img src="<?= h(img_url($s['image'])) ?>" alt="<?= h($s['alt'] ?? '') ?>"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?>>
        <?php if ($link): ?></a><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (count($slides) > 1): ?>
    <button class="slider__btn slider__btn--prev" type="button" aria-label="前へ"><?= ico('left') ?></button>
    <button class="slider__btn slider__btn--next" type="button" aria-label="次へ"><?= ico('right') ?></button>
    <div class="slider__dots" role="tablist"></div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- 営業案内：来る人がいちばん知りたいことを、スライドのすぐ下に -->
<section class="info-bar" aria-label="営業案内">
  <div class="wrap info-bar__inner">
    <p class="info-bar__item"><?= ico('clock') ?><span><small>営業時間</small><b>10:00〜最終レースまで</b></span></p>
    <p class="info-bar__item"><?= ico('map') ?><span><small>アクセス</small><b>中洲川端駅 4番出口 直結</b></span></p>
    <p class="info-bar__item"><?= ico('phone') ?><span><small>お問い合わせ（9:30〜17:00）</small><a href="tel:0922715111"><b>092-271-5111</b></a></span></p>
    <a class="info-bar__more" href="<?= h(url('access.php')) ?>">アクセスを見る<?= ico('arrow') ?></a>
  </div>
</section>

<section class="sec" id="news">
  <div class="wrap">
    <div class="sec-head">
      <?= section_title('News', 'お知らせ') ?>
      <a class="link-more" href="<?= h(url('news/')) ?>">すべてのお知らせ<?= ico('arrow') ?></a>
    </div>
    <div class="tabs js-tabs" role="tablist" aria-label="お知らせの種類">
      <?php foreach ($tabs as $key => $label): ?>
      <button type="button" role="tab" id="tab-<?= h($key) ?>" aria-controls="panel-<?= h($key) ?>" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= h($label) ?></button>
      <?php endforeach; ?>
    </div>
    <?php foreach ($tabs as $key => $label):
      $rows = $key === 'all' ? $all : array_values(array_filter($all, fn($n) => $n['cat'] === $key)); ?>
    <div class="tab-panel" role="tabpanel" id="panel-<?= h($key) ?>" aria-labelledby="tab-<?= h($key) ?>"<?= $key === 'all' ? '' : ' hidden' ?>>
      <?= news_cards(array_slice($rows, 0, TOP_NEWS_COUNT)) ?>
      <?php if ($key !== 'all'): ?>
      <p class="more"><a class="link-more" href="<?= h(url('news/?cat=' . $key)) ?>"><?= h($label) ?>の一覧を見る<?= ico('arrow') ?></a></p>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?= instagram_banner() ?>
  </div>
</section>

<!-- 開催スケジュール：紺の面にして、ページの中で目立たせる -->
<section class="sec sec--navy" id="schedule">
  <div class="wrap">
    <?= section_title('Schedule', '開催スケジュール') ?>
    <div class="schedule-grid">
      <?= schedule_block('satellite') ?>
      <?= schedule_block('baoo') ?>
    </div>
  </div>
</section>

<section class="sec sec--soft" id="floor">
  <div class="wrap">
    <?= section_title('Floor guide', 'フロアガイド') ?>
    <p class="floor-lead">ゲイツビル3Fに、けいりん・オートレース、地方競馬、ポーカーの<br class="pc">3つの施設がそろっています。</p>
    <ul class="venues">
      <li class="venue venue--keirin reveal">
        <a href="<?= h(url('satellite.php')) ?>">
          <span class="venue__art"><img src="<?= h(legacy('2024/03/img-2-child.png')) ?>" alt="" width="148" height="85" loading="lazy"></span>
          <span class="venue__tag">けいりん・オートレース</span>
          <span class="venue__name">サテライト中洲</span>
          <span class="venue__desc">場外車券売場。プレミアムルーム・ロイヤルルームもあります。</span>
          <span class="venue__go">詳しく見る<?= ico('arrow') ?></span>
        </a>
      </li>
      <li class="venue venue--keiba reveal">
        <a href="https://www.baoo.jp/hakata" target="_blank" rel="noopener">
          <span class="venue__art"><img src="<?= h(legacy('2024/03/img-animal2.png')) ?>" alt="" width="78" height="103" loading="lazy"></span>
          <span class="venue__tag">地方競馬</span>
          <span class="venue__name">BAOO博多</span>
          <span class="venue__desc">全国の地方競馬の馬券が買える、場外馬券売場です。</span>
          <span class="venue__go">公式サイト<?= ico('external') ?></span>
        </a>
      </li>
      <li class="venue venue--poker reveal">
        <a href="https://mpj-portal.jp/official/nakasu/" target="_blank" rel="noopener">
          <span class="venue__art"><img src="<?= h(legacy('2025/07/icon_mHOLDEM.svg')) ?>" alt="" width="84" height="100" loading="lazy"></span>
          <span class="venue__tag">ポーカー</span>
          <span class="venue__name">m HOLD'EM 中洲</span>
          <span class="venue__desc">はじめての方も気軽に楽しめる、ポーカーの施設です。</span>
          <span class="venue__go">公式サイト<?= ico('external') ?></span>
        </a>
      </li>
    </ul>
    <div class="floor reveal">
      <img src="<?= h(legacy('2025/07/2507_img_floor_guide-1024x731.png')) ?>" alt="ゲイツビル3Fのフロア図（サテライト中洲・BAOO博多・m HOLD'EM 中洲・くら寿司の配置）" loading="lazy">
    </div>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
