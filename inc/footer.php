<?php
/** 公開ページ共通のフッター */
$banners = [
    ['https://keirin.jp/pc/login', '2024/02/keirinjp.svg', 'KEIRIN.JP'],
    ['https://www3.city.kurume.fukuoka.jp/kurume-keirin', '2024/02/kurumekeirin.svg', '久留米競輪場'],
    ['https://autorace.jp', '2024/02/logo_autoRace.svg', 'オートレース'],
    ['https://www.iizuka-auto.jp', '2024/02/logo_iizuka.svg', '飯塚オートレース'],
    ['https://mpj-portal.jp/official/nakasu', '2025/07/logo_mHOLDEM.svg', "m HOLD'EM 中洲"],
    ['https://www.baoo.jp/hakata', '2024/02/logo_bao.svg', 'BAOO博多'],
];
?>
</main>

<footer class="site-footer">
  <div class="site-footer__town" aria-hidden="true" style="background-image:url('<?= h(legacy('2024/02/Group-5401.png')) ?>')">
    <div class="site-footer__town-inner">
      <img src="<?= h(legacy('2024/02/children_footer.svg')) ?>" alt="" width="128" height="142" loading="lazy">
    </div>
  </div>
  <div class="site-footer__body">
    <div class="site-footer__inner">
      <div class="site-footer__info">
        <img class="site-footer__logo" src="<?= h(legacy('2024/02/Logo.svg')) ?>" alt="サテライト中洲" width="260" height="38" loading="lazy">
        <address>
          〒810-0801 福岡市博多区中洲3-7-24 ゲイツビル3F<br>
          <a href="tel:0922715111"><?= ico('phone') ?>092-271-5111</a>
        </address>
        <ul class="site-footer__links">
          <li><a href="<?= h(url('')) ?>">ホーム</a></li>
          <li><a href="<?= h(url('satellite.php')) ?>">サテライト中洲</a></li>
          <li><a href="https://www.baoo.jp/hakata" target="_blank" rel="noopener">BAOO博多</a></li>
          <li><a href="https://mpj-portal.jp/official/nakasu/" target="_blank" rel="noopener">m HOLD'EM 中洲</a></li>
          <li><a href="<?= h(url('news/')) ?>">お知らせ</a></li>
          <li><a href="<?= h(url('access.php')) ?>">アクセス</a></li>
        </ul>
        <?= sns_links('sns sns--footer') ?>
      </div>
      <ul class="site-footer__banners">
        <?php foreach ($banners as [$href, $img, $alt]): ?>
        <li><a href="<?= h($href) ?>" target="_blank" rel="noopener"><img src="<?= h(legacy($img)) ?>" alt="<?= h($alt) ?>" loading="lazy"></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <p class="site-footer__copy">&copy; Satellite Nakasu All Rights Reserved.</p>
  </div>
</footer>

<a class="to-top" href="#main" aria-label="ページの先頭へ"><?= ico('up') ?></a>

<!-- スマホだけ：画面下に固定するボタン（下にスクロール中は隠れ、上に戻すと出る） -->
<nav class="sp-dock js-dock" aria-label="よく使うリンク">
  <a class="sp-dock__tel" href="tel:0922715111"><?= ico('phone') ?>電話する</a>
  <a href="<?= h(url('access.php')) ?>"><?= ico('map') ?>アクセス</a>
  <a href="<?= h(url('news/')) ?>"><?= ico('news') ?>お知らせ</a>
  <a href="<?= h(INSTAGRAM_URL) ?>" target="_blank" rel="noopener"><?= ico('instagram') ?>Instagram</a>
</nav>
<script src="<?= h(url('assets/js/main.js')) ?>?v=<?= filemtime(ROOT_DIR . '/assets/js/main.js') ?>" defer></script>
</body>
</html>
