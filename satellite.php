<?php
require __DIR__ . '/inc/functions.php';

$current    = 'satellite';
$page_title = 'サテライト中洲（けいりん・オートレース）';
$page_desc  = 'サテライト中洲は会員制のけいりん・オートレース場外車券売場です。一般フロア、ロイヤルルーム、プレミアムルームの施設案内と会員登録の方法をご案内します。';

$news = published_news('keirin');

$facilities = [
    ['2024/02/Mask-Group-5.jpg', '入場ゲート', ''],
    ['2024/02/Mask-Group-6.jpg', '入会申込受付', ''],
    ['2024/03/Mask-Group-19.jpg', '一般フロア（競輪）', '明るく清潔なフロア。セキュリティも万全です。'],
    ['2024/03/Mask-Group-18.jpg', '一般フロア（オートレース）', '入場無料。別途会員登録が必要です。'],
    ['2024/03/Mask-Group-16.jpg', 'ロイヤルルーム（有料席）', 'シングル席 2,000円／ペア席 3,500円'],
    ['2024/02/Mask-Group-10.jpg', 'プレミアムルーム（有料個室）', 'くつろぎの空間を2部屋ご用意しております。※現在は競輪のみご利用いただけます。'],
    ['2024/03/Mask-Group-17.jpg', '自動発払機', ''],
    ['2024/03/Mask-Group-20.jpg', '自動販売機コーナー', ''],
    ['2024/02/Mask-Group-13.jpg', '情報用PC', ''],
];

$floors = [
    'けいりん' => [
        '窓口数'   => '自動発払機 6窓／有人発払機 1窓',
        '映像機器' => '60インチモニター 3台／40インチモニター 18台／16インチモニター 5台',
        '情報提供' => '情報用PC（競輪の公式サイトが見られます）',
        '席数'     => '45席',
    ],
    'オートレース' => [
        '窓口数'   => '自動発払機 3窓／有人発払機 1窓',
        '映像機器' => '60インチモニター 2台／40インチモニター 10台',
        '席数'     => '35席',
    ],
    'ロイヤルルーム' => [
        '料金'               => 'シングル席 2,000円／ペア席 3,500円',
        '窓口数（けいりん）' => '自動発払機 2窓／有人発払機 1窓',
        '窓口数（オート）'   => '自動発払機 2窓',
        '映像機器'           => '60インチモニター 4台／16インチモニター 32台（卓上）',
        '情報提供'           => '情報用PC（競輪・オートの公式サイトが見られます）',
        '席'                 => 'お一人様用のプライベートなブースです。お二人用のペアシートもございます。',
    ],
    'プレミアムルーム（2部屋）' => [
        '映像機器（各部屋）' => '52インチモニター 1台／16インチモニター 4台／地上波視聴用TV 1台',
        '情報提供'           => '情報用PC（競輪・オートの公式サイトが見られます）',
        'ご利用'             => '現在は競輪のみご利用いただけます。',
    ],
];

require __DIR__ . '/inc/header.php';
?>

<div class="page-head page-head--venue">
  <div class="wrap">
    <img class="page-head__chara page-head__chara--l" src="<?= h(legacy('2024/02/icon_banner.png')) ?>" alt="" aria-hidden="true">
    <div>
      <h1 class="venue-title">
        <img src="<?= h(legacy('2024/02/img_text_banner.png')) ?>" alt="サテライト中洲" width="332" height="45">
        <img class="venue-title__sub" src="<?= h(legacy('2024/02/img_text_banner2.png')) ?>" alt="オートレース中洲" width="383" height="43">
      </h1>
      <p class="venue-sub">会員制 けいりん・オートレース 場外車券売場</p>
    </div>
    <img class="page-head__chara page-head__chara--r" src="<?= h(legacy('2024/02/icon_banner2.png')) ?>" alt="" aria-hidden="true">
  </div>
</div>

<nav class="page-toc" aria-label="このページの内容">
  <div class="wrap">
    <a href="#news">お知らせ</a><a href="#schedule">開催スケジュール</a><a href="#guidance">ご案内動画</a><a href="#facility">施設案内</a><a href="#member">会員登録</a><a href="#floor">フロアマップ</a><a href="#guide">店舗案内</a>
  </div>
</nav>

<section class="sec" id="news">
  <div class="wrap">
    <?= section_title('News', 'お知らせ') ?>
    <?= news_list(array_slice($news, 0, TOP_NEWS_COUNT), false, false) ?>
    <p class="more"><a class="link-more" href="<?= h(url('news/?cat=keirin')) ?>">けいりん・オートレースのお知らせ一覧<?= ico('arrow') ?></a></p>
  </div>
</section>

<section class="sec sec--tint" id="schedule">
  <div class="wrap">
    <?= section_title('Schedule', '開催スケジュール') ?>
    <?= schedule_page('satellite') ?>
  </div>
</section>

<section class="sec" id="guidance">
  <div class="wrap wrap--narrow">
    <?= section_title('Guidance', 'ご案内動画') ?>
    <!-- 今のサイトと同じ YouTube の動画。押すまでは読み込まない（ページを軽くするため） -->
    <div class="post-video video-facade js-video" data-id="<?= h(GUIDANCE_VIDEO) ?>">
      <button type="button" class="video-facade__btn" aria-label="サテライト中洲のご案内動画を再生する">
        <img src="https://i.ytimg.com/vi/<?= h(GUIDANCE_VIDEO) ?>/hqdefault.jpg" alt="" loading="lazy">
        <span class="video-facade__play" aria-hidden="true"></span>
      </button>
    </div>
    <p class="video-note"><a href="https://www.youtube.com/watch?v=<?= h(GUIDANCE_VIDEO) ?>" target="_blank" rel="noopener">YouTubeで見る<?= ico('external') ?></a></p>
  </div>
</section>

<section class="sec" id="facility">
  <div class="wrap">
    <?= section_title('Information', '施設案内') ?>
    <ul class="facilities">
      <?php foreach ($facilities as [$img, $name, $desc]): ?>
      <li class="facility">
        <img src="<?= h(legacy($img)) ?>" alt="<?= h($name) ?>の様子" loading="lazy">
        <h3><?= h($name) ?></h3>
        <?php if ($desc): ?><p><?= h($desc) ?></p><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <ul class="facility-extra">
      <li>コイン式ロッカー（1回200円）</li>
      <li>喫煙室（ロイヤルルーム内）</li>
    </ul>
  </div>
</section>

<section class="sec sec--tint" id="member">
  <div class="wrap wrap--narrow">
    <div class="member-head">
      <?= section_title('Member', '会員登録の手順') ?>
      <p class="bubble" aria-label="入会金無料"><span>入会金</span><b>無料</b></p>
    </div>
    <p class="lead">当施設のご利用には会員登録が必要です。受付にてお申し込みいただけます。</p>
    <ol class="steps">
      <li class="step">
        <span class="step__no">1</span>
        <h3>必要なものをお持ちください</h3>
        <ul class="check-list">
          <li><strong>本人確認書類</strong>（いずれか1点）<br>運転免許証・健康保険証・パスポート・外国人登録証・住民票
            <small>※書類の住所と現住所が違う場合は、公共料金の領収書や住民票など、現住所が確認できる書類もお持ちください。</small></li>
          <li><strong>印鑑</strong></li>
          <li><strong>会費 2,000円</strong>（2年間有効）</li>
        </ul>
      </li>
      <li class="step">
        <span class="step__no">2</span>
        <h3>受付でお申し込み</h3>
        <p>受付でお申し込みください。会員カードの引き換え日までは「入会申込受付証」でご入場いただけます。</p>
      </li>
      <li class="step">
        <span class="step__no">3</span>
        <h3>会員カードのお渡し</h3>
        <p>お申し込みから2〜3日後に会員カードをお渡しします。</p>
      </li>
    </ol>

    <div class="rules">
      <h3><?= ico('info') ?>ご利用について</h3>
      <ul>
        <li>当施設は会員制のため、ご入場には会員登録が必要です。</li>
        <li>未成年者および学生・生徒は入会できません（20歳以上の学生は除く）。</li>
        <li>暴力団員および反社会的行為を行う方は入会できません。</li>
        <li>専用の駐車場はございません。</li>
        <li>場内での飲酒はできません。</li>
      </ul>
    </div>
  </div>
</section>

<section class="sec" id="floor">
  <div class="wrap">
    <?= section_title('Floor map', 'フロアマップ') ?>
    <div class="floor-map">
      <img src="<?= h(legacy('2025/03/Group-472.png')) ?>" alt="サテライト中洲のフロアマップ（けいりん・オートレースの一般フロア、ロイヤルルーム、プレミアムルーム、受付、発払機の配置）" loading="lazy">
      <div class="floor-specs">
        <?php foreach ($floors as $name => $rows): ?>
        <div class="spec">
          <h3><?= h($name) ?></h3>
          <dl>
            <?php foreach ($rows as $k => $v): ?>
            <dt><?= h($k) ?></dt><dd><?= h($v) ?></dd>
            <?php endforeach; ?>
          </dl>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="sec sec--tint" id="guide">
  <div class="wrap wrap--narrow">
    <?= section_title('Guide', '店舗案内') ?>
    <dl class="guide">
      <dt>店舗名</dt><dd>サテライト中洲（会員制 けいりん・オートレース 場外車券売場）</dd>
      <dt>住所</dt><dd>福岡市博多区中洲3-7-24 ゲイツビル3F　<a href="<?= h(url('access.php')) ?>">アクセス</a></dd>
      <dt>電話</dt><dd><a href="tel:0922715111">092-271-5111</a></dd>
    </dl>
  </div>
</section>

<?php require __DIR__ . '/inc/footer.php'; ?>
