<?php
require __DIR__ . '/inc/functions.php';

$current    = 'access';
$page_title = 'アクセス';
$page_desc  = 'サテライト中洲へのアクセス。福岡市営地下鉄空港線「中洲川端駅」4番出口より直結。福岡市博多区中洲3-7-24 ゲイツビル3F。';
require __DIR__ . '/inc/header.php';
?>

<div class="page-head">
  <div class="wrap"><?= section_title('Access', 'アクセス', 'h1') ?></div>
</div>

<section class="sec sec--first">
  <div class="wrap">
    <div class="access">
      <div class="access__map">
        <iframe src="https://maps.google.com/maps?q=%E7%A6%8F%E5%B2%A1%E7%9C%8C%E7%A6%8F%E5%B2%A1%E5%B8%82%E5%8D%9A%E5%A4%9A%E5%8C%BA%E4%B8%AD%E6%B4%B23-7-24&amp;t=m&amp;z=16&amp;output=embed&amp;iwloc=near" title="サテライト中洲の地図" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        <a class="link-more" href="https://www.google.com/maps/search/?api=1&amp;query=%E7%A6%8F%E5%B2%A1%E5%B8%82%E5%8D%9A%E5%A4%9A%E5%8C%BA%E4%B8%AD%E6%B4%B23-7-24+%E3%82%B2%E3%82%A4%E3%83%84%E3%83%93%E3%83%AB" target="_blank" rel="noopener">Googleマップで開く<?= ico('external') ?></a>
      </div>
      <dl class="access__info">
        <dt><?= ico('building') ?>住所</dt>
        <dd>〒810-0801<br>福岡県福岡市博多区中洲3-7-24 ゲイツビル3F</dd>
        <dt><?= ico('phone') ?>電話</dt>
        <dd>
          サテライト中洲　<a href="tel:0922715111">092-271-5111</a><br>
          BAOO博多　<a href="tel:0922912800">092-291-2800</a>
        </dd>
        <dt><?= ico('clock') ?>営業時間</dt>
        <dd>10:00〜最終レースまで<br><small>お問い合わせ 9:30〜17:00</small></dd>
      </dl>
    </div>
  </div>
</section>

<section class="sec sec--tint">
  <div class="wrap">
    <?= section_title('Transportation', '交通手段') ?>
    <ul class="routes">
      <li class="route">
        <span class="route__ico"><?= ico('train') ?></span>
        <h3>地下鉄</h3>
        <p>福岡市営地下鉄 空港線<br>「<strong>中洲川端駅</strong>」4番出口より<strong>直結</strong></p>
      </li>
      <li class="route">
        <span class="route__ico"><?= ico('bus') ?></span>
        <h3>バス</h3>
        <p>「<strong>東中洲</strong>」バス停下車<br>明治通り 博多駅方面行き：徒歩1分<br>明治通り 天神方面行き：徒歩2分</p>
      </li>
      <li class="route">
        <span class="route__ico"><?= ico('cycle') ?></span>
        <h3>自転車</h3>
        <p>ゲイツビル駐輪場をご利用ください。<br>（1階 博多川沿いから入れます）</p>
      </li>
    </ul>
    <p class="note"><?= ico('info') ?>サテライト中洲には専用の駐車場がございません。</p>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
