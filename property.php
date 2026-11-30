<?php
require 'db.php';

$id = filter_var(input_string($_GET['id'] ?? ''), FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('物件が見つかりませんでした。');
}

$serviceAreas = ['鶴見区', '神奈川区', '西区', '中区', '南区', '港南区', '保土ケ谷区', '旭区', '磯子区', '金沢区', '港北区', '緑区', '青葉区', '都筑区', '戸塚区', '栄区', '泉区', '瀬谷区', '川崎区', '幸区', '中原区', '高津区', '宮前区', '多摩区', '麻生区', '横浜市', '川崎市'];
$stmt = $pdo->prepare('SELECT * FROM properties WHERE id = ? AND area IN (' . implode(',', array_fill(0, count($serviceAreas), '?')) . ')');
$stmt->execute(array_merge([$id], $serviceAreas));
$property = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$property) {
    http_response_code(404);
    exit('物件が見つかりませんでした。');
}
$isCustomer = !empty($_SESSION['customer_id']);
$isFavorite = $isCustomer && in_array($id, customer_favorite_ids($pdo, (int)$_SESSION['customer_id']), true);
$hasMyReservation = false;
$myReservationStatus = '';
if ($isCustomer) {
    $stmt = $pdo->prepare('SELECT status FROM reservations WHERE property_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$id, (int)$_SESSION['customer_id']]);
    $myReservationStatus = (string)($stmt->fetchColumn() ?: '');
    $hasMyReservation = in_array($myReservationStatus, ['pending', 'active'], true);
}
if ($property['status'] === 'reserved' && !$hasMyReservation) {
    http_response_code(404);
    exit('物件が見つかりませんでした。');
}
$reservationMessages = [
    'pending' => 'お申込みを受け付けました。担当者が確認後、ご連絡いたします。承認前の受付状態です。',
    'cancelled' => '申込をキャンセルしました。',
    'unavailable' => '申し訳ありません。この物件は現在お申込みを受け付けておりません。',
    'error' => '処理できませんでした。もう一度お試しください。',  
];
$reservationMessage = $reservationMessages[input_string($_GET['reservation'] ?? '')] ?? '';
$favoriteCsrf = $isCustomer ? csrf_token() : '';
$imageStmt = $pdo->prepare('SELECT image_path FROM property_images WHERE property_id = ? ORDER BY sort_order ASC, id ASC');
$imageStmt->execute([$id]);
$additionalPropertyImages = $imageStmt->fetchAll(PDO::FETCH_COLUMN);
$mainImage = $property['image'] ?: 'images/property1.jpg';
$hasReferenceImages = !$additionalPropertyImages && !str_starts_with($mainImage, 'images/uploads/');
$galleryImages = [['src' => $mainImage, 'label' => '物件写真 1', 'alt' => $property['name'] . 'の物件写真']];
foreach ($additionalPropertyImages as $index => $imagePath) {
    $galleryImages[] = ['src' => $imagePath, 'label' => '物件写真 ' . ($index + 2), 'alt' => $property['name'] . 'の物件写真'];
}
if ($hasReferenceImages) {
    $galleryImages = [
    ['src' => $mainImage, 'label' => '物件写真', 'alt' => $property['name']],
    ['src' => 'images/unsplash-exterior.jpg', 'label' => '外観の参考写真', 'alt' => '集合住宅の外観参考写真', 'credit' => 'Photo: Anthony DELANOIX / Unsplash', 'source_url' => 'https://unsplash.com/photos/apartment-building-JTcLVcE80B8'],
    ['src' => 'images/unsplash-living.jpg', 'label' => 'リビング・キッチンの参考写真', 'alt' => 'リビングとキッチンの参考写真', 'credit' => 'Photo: Danny Greenberg / Unsplash', 'source_url' => 'https://unsplash.com/photos/an-interior-shot-shows-a-modern-kitchen-and-living-room-QbdgGRQOHdM'],
    ['src' => 'images/unsplash-open-plan.jpg', 'label' => 'オープンキッチンの参考写真', 'alt' => '明るいオープンキッチンの参考写真', 'credit' => 'Photo: Louie A / Unsplash', 'source_url' => 'https://unsplash.com/photos/a-modern-kitchen-and-living-space-are-shown-e5yEXmGWjKo'],
    ['src' => 'images/unsplash-bedroom.jpg', 'label' => '寝室の参考写真', 'alt' => 'モダンな寝室の参考写真', 'credit' => 'Photo: Lukáš Parničan / Unsplash', 'source_url' => 'https://unsplash.com/photos/a-modern-bedroom-with-a-bed-and-built-in-lighting-LZ3IQuhGbQE'],
    ['src' => 'images/unsplash-bathroom.jpg', 'label' => '浴室の参考写真', 'alt' => 'モダンな浴室の参考写真', 'credit' => 'Photo: Billy Jo Catbagan / Unsplash', 'source_url' => 'https://unsplash.com/photos/a-bathroom-with-a-mirror-and-a-sink-o9tSmffkg7w'],
    ['src' => 'images/unsplash-kitchen.jpg', 'label' => 'キッチンの参考写真', 'alt' => 'キッチンの参考写真', 'credit' => 'Photo: Y K / Unsplash', 'source_url' => 'https://unsplash.com/photos/kitchen-interior-bn4Ve3NjQ8g'],
    ['src' => 'images/floor-plan-1k.svg', 'label' => '1K間取りイメージ（実際の間取りではありません）', 'alt' => '玄関、キッチン、浴室、居室を描いた1K間取りのイメージ'],
    ];
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($property['name']) ?> | Sora Living</title>
  <link rel="stylesheet" href="style.css?v=20261126-10">
  <!-- Vercel Web Analytics -->
  <script>
    window.va = window.va || function () { (window.vaq = window.vaq || []).push(arguments); };
  </script>
  <script defer src="/_vercel/insights/script.js"></script>
</head>
<body>
<?php include ((basename(__DIR__) === 'admin' ? dirname(__DIR__) : __DIR__) . '/includes/site-brand.php'); ?>
<div class="page-shell">
  <p><a href="index.php">← お部屋探しに戻る</a></p>
  <article class="search-section">
    <h2><?= h($property['name']) ?></h2>
    <?php if ($reservationMessage !== ''): ?>
  <p class="success-message" role="status"><?= h($reservationMessage) ?></p>
<?php endif; ?>
    <?php if ($myReservationStatus === 'rejected'): ?><p class="error-message" role="status">前回のお申込は見送られました。詳しい内容はお問い合わせください。</p><?php endif; ?>
    <p class="transaction-badge"><?= $property['transaction_type'] === 'sale' ? '売買物件' : '賃貸物件' ?></p>
    <section class="property-gallery" aria-label="物件写真">
      <div class="gallery-stage">
        <div class="gallery-track" data-gallery-track>
          <?php foreach ($galleryImages as $index => $image): ?>
            <figure class="gallery-slide<?= $index === 0 ? ' is-active' : '' ?>" data-gallery-slide="<?= $index ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
              <img src="<?= h($image['src']) ?>" alt="<?= h($image['alt']) ?>" <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
              <figcaption><?= h($image['label']) ?><?php if (!empty($image['credit'])): ?> <a href="<?= h($image['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($image['credit']) ?></a><?php endif; ?></figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
        <?php if (count($galleryImages) > 1): ?>
          <button class="gallery-arrow gallery-prev" type="button" aria-label="前の写真へ"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
          <button class="gallery-arrow gallery-next" type="button" aria-label="次の写真へ"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
        <?php endif; ?>
      </div>
      <div class="gallery-meta"><span data-gallery-count aria-live="polite">1 / <?= count($galleryImages) ?></span><?php if (count($galleryImages) > 1): ?><button class="gallery-toggle" type="button" data-gallery-toggle aria-pressed="false">自動再生を停止</button><?php endif; ?><?php if ($hasReferenceImages): ?><span>一部は室内・間取りのイメージ画像です</span><?php endif; ?></div>
      <div class="gallery-thumbnails" aria-label="写真を選択">
        <?php foreach ($galleryImages as $index => $image): ?>
          <button class="gallery-thumb<?= $index === 0 ? ' is-active' : '' ?>" type="button" data-gallery-thumb="<?= $index ?>" aria-label="<?= h($image['label']) ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>">
            <img src="<?= h($image['src']) ?>" alt="" loading="lazy">
          </button>
        <?php endforeach; ?>
      </div>
    </section>
    <?php if ($property['station']): ?><p><strong>最寄り駅：</strong><?= h($property['station']) ?></p><?php endif; ?>
    <?php if ($property['area']): ?><p><strong>地域：</strong><?= h($property['area']) ?></p><?php endif; ?>
    <p><strong>間取り：</strong><?= h($property['layout']) ?></p>
    <?php if ($property['area_sqm'] !== null): ?><p><strong>専有面積：</strong><?= h($property['area_sqm']) ?>m²</p><?php endif; ?>
    <?php if ($property['floor_number'] !== null): ?><p><strong>所在階：</strong><?= (int)$property['floor_number'] ?>階</p><?php endif; ?>
    <?php if ($property['transaction_type'] === 'rent'): ?>
      <p class="price"><strong>家賃（月額）：</strong><?= number_format((int)$property['rent']) ?>円</p>
      <?php if ($property['management_fee'] !== null): ?><p><strong>管理費・共益費：</strong><?= number_format((int)$property['management_fee']) ?>円／月</p><?php endif; ?>
      <?php if ($property['deposit_amount'] !== null): ?><p><strong>敷金：</strong><?= number_format((int)$property['deposit_amount']) ?>円</p><?php endif; ?>
      <?php if ($property['key_money_amount'] !== null): ?><p><strong>礼金：</strong><?= number_format((int)$property['key_money_amount']) ?>円</p><?php endif; ?>
      <?php if ($property['initial_cost'] !== null): ?><p><strong>初期費用の目安：</strong><?= number_format((int)$property['initial_cost']) ?>円</p><?php endif; ?>
      <?php if ((int)($property['initial_cost_breakdown_enabled'] ?? 0) === 1): ?>
        <details class="initial-cost-breakdown">
          <summary>初期費用の内訳を見る</summary>
          <ul>
            <li>前家賃・日割り家賃：<?= number_format((int)$property['upfront_rent_amount']) ?>円</li>
            <li>管理費・共益費：<?= number_format((int)$property['management_fee']) ?>円</li>
            <li>敷金：<?= number_format((int)$property['deposit_amount']) ?>円</li>
            <li>礼金：<?= number_format((int)$property['key_money_amount']) ?>円</li>
            <li>仲介手数料（税込）：<?= number_format((int)$property['brokerage_fee_amount']) ?>円</li>
            <li>保証会社利用料：<?= number_format((int)$property['guarantee_fee_amount']) ?>円</li>
            <li>火災保険料：<?= number_format((int)$property['insurance_fee_amount']) ?>円</li>
            <li>鍵交換費：<?= number_format((int)$property['key_exchange_fee_amount']) ?>円</li>
            <li>その他契約費用：<?= number_format((int)$property['other_initial_fee_amount']) ?>円</li>
          </ul>
          <p>概算です。契約条件や入居日により変わります。敷金は退去時に精算され、残額が返還される場合があります。</p>
        </details>
      <?php endif; ?>
    <?php else: ?>
      <p class="price"><strong>販売価格：</strong><?= number_format((int)$property['sale_price']) ?>円</p>
      <?php if ($property['initial_cost'] !== null): ?><p><strong>諸費用の目安：</strong><?= number_format((int)$property['initial_cost']) ?>円</p><?php endif; ?>
    <?php endif; ?>
    <p><strong>ペット：</strong><?= (int)$property['pet_allowed'] === 1 ? '相談可' : '不可' ?></p>
    <p><strong>募集状況：</strong><?= $myReservationStatus === 'pending' ? '申込確認中' : ($myReservationStatus === 'active' ? '申込承認済み' : (['available'=>'募集中','reserved'=>'申込あり','rented'=>'契約済み'][$property['status']] ?? '募集中')) ?> ・ 更新 <?= h(substr((string)$property['updated_at'],0,10)) ?></p>
    <?php if (trim((string)$property['description']) !== ''): ?>
      <p><?= nl2br(h($property['description'])) ?></p>
    <?php endif; ?>
    <p><button type="button" class="fav-button" data-id="<?= (int)$property['id'] ?>" data-authenticated="<?= $isCustomer ? '1' : '0' ?>" data-favorite="<?= $isFavorite ? '1' : '0' ?>" data-csrf="<?= h($favoriteCsrf) ?>"></button></p>
    <?php if ($property['status'] === 'available'): ?>
  <?php if ($isCustomer): ?>
    <p>申込後、管理者が内容を確認します。承認後に担当者からご連絡します。</p>
    <form method="POST" action="reverve.php">
      <input type="hidden" name="csrf" value="<?= h($favoriteCsrf) ?>">
      <input type="hidden" name="property_id" value="<?= (int)$property['id'] ?>">
      <input type="hidden" name="action" value="reserve">
      <button type="submit" class="contact-link">この物件に申し込む</button>
    </form>
  <?php else: ?>
    <p><a href="member-login.php">予約するにはログインしてください</a></p>
  <?php endif; ?>
  <p><a href="contact.php?property_id=<?= (int)$property['id'] ?>">この物件について問い合わせる</a></p>
<?php elseif ($hasMyReservation): ?>
  <form method="POST" action="reverve.php" onsubmit="return confirm('申込を取り消しますか？');">
    <input type="hidden" name="csrf" value="<?= h($favoriteCsrf) ?>">
    <input type="hidden" name="property_id" value="<?= (int)$property['id'] ?>">
    <input type="hidden" name="action" value="cancel">
    <button type="submit" class="secondary-button">申込を取り消す</button>
  </form>
<?php elseif ($property['status'] === 'rented'): ?>
  <p>こちらの物件は契約済みです。</p>
<?php else: ?>
  <p>こちらの物件は現在お申込みを受け付けておりません。</p>
<?php endif; ?>
  </article>
</div>
<script src="favorites.js?v=20261126-1"></script>
<script src="property-gallery.js?v=5"></script>
</body>
</html>
