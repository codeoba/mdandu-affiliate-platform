<?php use App\View; ?>

<section class="hero" style="margin-bottom:24px;">
  <div class="hero-content">
    <span class="hero-tag"><?= $owner['role'] === 'merchant' ? 'Official Vendor Store' : 'Curated Promoter Storefront' ?></span>
    <h1><?= View::e($owner['name']) ?><?= !empty($owner['is_verified']) ? ' <span title="Verified" style="color:#6ee7b7;">✓</span>' : '' ?></h1>
    <p><?= View::e($owner['bio'] ?: 'Chagua bidhaa bora hapa chini na ununue kwa usalama.') ?></p>
    <?php if (!empty($owner['location'])): ?>
      <div style="font-size:0.88rem; opacity:0.9;">Mahali: <strong><?= View::e($owner['location']) ?></strong> · Code: <code><?= View::e($owner['ref_code']) ?></code></div>
    <?php endif; ?>
  </div>
</section>

<section class="offer-list">
  <?php foreach ($products as $p): ?>
    <?php $buyUrl = '/hop?aff=' . urlencode($owner['ref_code']) . '&pid=' . (int)$p['id']; ?>
    <article class="offer-card">
      <?php $coverBg = !empty($p['image_url']) ? 'background:linear-gradient(180deg, rgba(15,23,42,0.35), rgba(15,23,42,0.8)), url(\'' . View::e($p['image_url']) . '\') center/cover no-repeat;' : ''; ?>
      <div class="offer-cover" style="<?= $coverBg ?>">
        <span class="badge badge-glass"><?= View::e($p['category']) ?></span>
        <span class="badge badge-gravity">Gravity: <?= number_format((float)$p['gravity_score'], 1) ?></span>
      </div>
      <div class="offer-body">
        <div>
          <h3 class="offer-title"><a href="<?= View::e($buyUrl) ?>"><?= View::e($p['title']) ?></a></h3>
          <p style="font-size:0.88rem; color:var(--muted); margin:6px 0 0;"><?= View::e(mb_substr($p['description'], 0, 100)) ?></p>
        </div>
        <div class="offer-foot" style="margin-top:14px;">
          <strong style="font-size:1.1rem; color:var(--primary);"><?= View::money((float)$p['price']) ?></strong>
          <a href="<?= View::e($buyUrl) ?>" class="btn btn-emerald btn-sm">Nunua Sasa</a>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</section>
