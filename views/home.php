<?php use App\View; ?>

<section class="hero">
  <div>
    <span class="hero-tag">Performance Affiliate Network</span>
    <h1>Chagua Ofa Yenye Gravity Kubwa, Tangaza, Lipwa Kamisheni Hadi 65%!</h1>
    <p>Mfumo wa kisasa kama ClickBank: Chagua bidhaa za kidijitali au halisi, tengeneza <strong>HopLink</strong> yako kwa bonyeza moja, fuatilia <strong>EPC &amp; Gravity</strong>, na toa pesa kupitia M-Pesa au Benki.</p>
    <div style="margin-top:20px; display:flex; gap:12px; flex-wrap:wrap;">
      <?php if (empty($currentUser)): ?>
        <a href="/register" class="btn btn-emerald">Jiunge Kama Promoter Bure</a>
        <a href="/login" class="btn btn-outline">Ingia Kwenye Dashibodi</a>
      <?php else: ?>
        <a href="<?= $currentUser['role'] === 'merchant' ? '/merchant' : '/affiliate' ?>" class="btn btn-emerald">Fungua Dashibodi Yangu</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-stats">
    <div class="hero-stat"><strong><?= (int)$networkStats['offers'] ?></strong><span>Active Offers</span></div>
    <div class="hero-stat"><strong><?= (int)$networkStats['affiliates'] ?>+</strong><span>Promoters</span></div>
    <div class="hero-stat"><strong><?= number_format((float)$networkStats['top_gravity'], 1) ?></strong><span>Top Gravity</span></div>
  </div>
</section>

<?php if (!empty($activeRef)): ?>
  <div class="alert alert-success">HopLink Active — Kodi ya Promoter: <strong><?= View::e($activeRef) ?></strong></div>
<?php endif; ?>

<div class="toolbar">
  <form method="get" action="/" style="display:flex; gap:10px; flex-wrap:wrap; flex:1; min-width:260px;">
    <input type="text" name="q" value="<?= View::e($q) ?>" class="input" placeholder="Tafuta ofa, kozi, software, au bidhaa..." style="flex:1; min-width:200px;" />
    <select name="sort" class="input" style="max-width:220px;" onchange="this.form.submit()">
      <option value="gravity" <?= $sort === 'gravity' ? 'selected' : '' ?>>Sort: Top Gravity</option>
      <option value="commission" <?= $sort === 'commission' ? 'selected' : '' ?>>Sort: Highest Commission</option>
      <option value="recurring" <?= $sort === 'recurring' ? 'selected' : '' ?>>Filter: Recurring Offers</option>
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Sort: Newest</option>
    </select>
    <?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= View::e($cat) ?>" /><?php endif; ?>
    <button type="submit" class="btn">Tafuta</button>
  </form>
</div>

<div class="chips">
  <a href="/?sort=<?= urlencode($sort) ?>" class="chip <?= $cat === '' ? 'active' : '' ?>">Makundi Yote</a>
  <?php foreach ($categories as $c): ?>
    <a href="/?cat=<?= urlencode($c) ?>&sort=<?= urlencode($sort) ?>" class="chip <?= $cat === $c ? 'active' : '' ?>"><?= View::e($c) ?></a>
  <?php endforeach; ?>
</div>

<div class="offer-list">
  <?php foreach ($products as $p): ?>
    <?php
      $avgPayout = $p['commission_type'] === 'fixed'
        ? (float)$p['commission_value']
        : round(((float)$p['price'] * (float)$p['commission_value']) / 100, 0);
      $affCode = !empty($currentUser) ? $currentUser['ref_code'] : 'YOURCODE';
      $hopLink = $baseUrl . '/hop?aff=' . urlencode($affCode) . '&pid=' . (int)$p['id'];
      $gravPct = min(100, max(10, (int)round((float)$p['gravity_score'])));
      $catLower = strtolower($p['category']);
      $coverClass = str_contains($catLower, 'soft') ? 'cat-soft' : (str_contains($catLower, 'health') ? 'cat-health' : (str_contains($catLower, 'ecom') ? 'cat-ecom' : ''));
    ?>
    <article class="offer-card">
      <?php $coverBg = !empty($p['image_url']) ? 'background:linear-gradient(180deg, rgba(15,23,42,0.35), rgba(15,23,42,0.8)), url(\'' . View::e($p['image_url']) . '\') center/cover no-repeat;' : ''; ?>
      <div class="offer-cover <?= $coverClass ?>" style="<?= $coverBg ?>">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
          <span class="badge badge-glass"><?= View::e($p['category']) ?></span>
          <div style="display:flex; gap:4px; flex-wrap:wrap;">
            <?php if (($p['product_type'] ?? 'physical') === 'digital'): ?>
              <span class="badge badge-glass">Digital</span>
            <?php endif; ?>
            <?php if (in_array($p['billing_cycle'] ?? 'one_time', ['monthly', 'yearly'], true) && (float)$p['recurring_percent'] > 0): ?>
              <span class="badge badge-recurring">Recurring <?= (float)$p['recurring_percent'] ?>%</span>
            <?php endif; ?>
          </div>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:flex-end;">
          <span style="font-size:0.8rem; opacity:0.9;">Vendor: <strong><?= View::e($p['merchant_name']) ?></strong><?= !empty($p['merchant_verified']) ? ' <span title="Verified Vendor" style="color:#6ee7b7;">✓</span>' : '' ?></span>
          <span class="badge badge-gravity">Gravity: <?= number_format((float)$p['gravity_score'], 1) ?></span>
        </div>
      </div>

      <div class="offer-body">
        <div>
          <h3 class="offer-title"><a href="/product?id=<?= (int)$p['id'] ?>"><?= View::e($p['title']) ?></a></h3>
          <?php if ((int)($p['review_count'] ?? 0) > 0): ?>
            <div style="font-size:0.82rem; color:#d97706; margin-top:4px; font-weight:600;">★ <?= number_format((float)$p['avg_rating'], 1) ?> (<?= (int)$p['review_count'] ?> reviews)</div>
          <?php endif; ?>
          <p style="font-size:0.88rem; color:var(--muted); margin:6px 0 0;"><?= View::e(mb_substr($p['description'], 0, 110)) ?></p>
          <div class="gravity-bar" title="Gravity Score: <?= number_format((float)$p['gravity_score'], 1) ?>">
            <div class="gravity-fill" style="width: <?= $gravPct ?>%;"></div>
          </div>
        </div>

        <div>
          <div class="offer-metrics">
            <div>
              <div class="metric-label">Avg Payout</div>
              <div class="metric-val green"><?= View::money($avgPayout) ?></div>
            </div>
            <div>
              <div class="metric-label">Commission</div>
              <div class="metric-val"><?= $p['commission_type'] === 'fixed' ? 'Fixed' : ((float)$p['commission_value'] . '%') ?></div>
            </div>
            <div>
              <div class="metric-label">Retail Price</div>
              <div class="metric-val"><?= View::money($p['price']) ?></div>
            </div>
          </div>
          <div class="offer-foot" style="margin-top:14px;">
            <a href="/product?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Sales Page</a>
            <button type="button" class="btn btn-emerald btn-sm"
              onclick='openPromoteModal(<?= json_encode($p["title"]) ?>, <?= json_encode($hopLink) ?>, <?= json_encode($p["affiliate_tools"]) ?>)'>
              Promote (Get HopLink)
            </button>
          </div>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</div>

<div id="promoteModal" class="modal-backdrop" onclick="if(event.target===this) closePromoteModal()">
  <div class="modal-box">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <h3 style="margin:0;" id="pmTitle">Promote Offer</h3>
      <button type="button" class="btn btn-outline btn-sm" onclick="closePromoteModal()">Funga</button>
    </div>
    <div class="form-row">
      <label>Campaign Tracking ID / TID (Hiari — mf. tiktok_bio, fb_ad1)</label>
      <input type="text" id="pmTid" class="input" placeholder="tiktok_bio" oninput="updateModalTid()" />
    </div>
    <div class="form-row">
      <label>HopLink Yako ya Kipekee (60-Day Cookie Tracking)</label>
      <div style="display:flex; gap:8px;">
        <input type="text" id="pmHopLink" class="input" readonly />
        <button type="button" class="btn" onclick="copyAffiliateLink(document.getElementById('pmHopLink').value, this)">Nakili</button>
      </div>
    </div>
    <div class="form-row">
      <label>Promo Swipe / Tangazo la Ku-copy (WhatsApp, TikTok, IG)</label>
      <textarea id="pmSwipe" class="input" rows="4" readonly></textarea>
    </div>
    <div style="display:flex; gap:10px; justify-content:flex-end;">
      <a id="pmWaBtn" href="#" target="_blank" class="btn btn-emerald">Shiriki WhatsApp Sasa</a>
    </div>
  </div>
</div>
