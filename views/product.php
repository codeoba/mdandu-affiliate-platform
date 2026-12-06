<?php use App\View; ?>

<a href="/" class="breadcrumb">&larr; Rudi Kwenye Affiliate Marketplace</a>

<div class="product-layout">
  <div>
    <?php $heroBg = !empty($product['image_url']) ? 'background:linear-gradient(135deg, rgba(15,23,42,0.75), rgba(30,27,75,0.85)), url(\'' . View::e($product['image_url']) . '\') center/cover no-repeat;' : ''; ?>
    <div class="product-hero-banner" style="<?= $heroBg ?>">
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <span class="badge badge-glass"><?= View::e($product['category']) ?></span>
        <span class="badge badge-glass"><?= ($product['product_type'] ?? 'physical') === 'digital' ? 'Digital Instant Delivery' : 'Physical Delivery' ?></span>
        <span class="badge badge-gravity">Gravity: <?= number_format((float)$product['gravity_score'], 1) ?></span>
        <?php if (in_array($product['billing_cycle'] ?? 'one_time', ['monthly', 'yearly'], true) && (float)$product['recurring_percent'] > 0): ?>
          <span class="badge badge-recurring">Recurring <?= (float)$product['recurring_percent'] ?>%</span>
        <?php endif; ?>
      </div>
      <h1><?= View::e($product['title']) ?></h1>
      <div style="color:#cbd5e1; font-size:0.92rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
          Vendor: <strong style="color:#fff;"><?= View::e($product['merchant_name']) ?></strong><?= !empty($product['merchant_verified']) ? ' <span title="Verified Vendor" style="color:#6ee7b7;">✓</span>' : '' ?> ·
          Mauzo: <strong style="color:#fff;"><?= (int)$product['total_sales'] ?></strong> ·
          Stock: <strong style="color:#fff;"><?= (int)$product['stock_qty'] ?></strong>
        </div>
        <?php if (!empty($currentUser)): ?>
          <form method="post" action="/watchlist/toggle" style="margin:0;">
            <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
            <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>" />
            <input type="hidden" name="back" value="/product?id=<?= (int)$product['id'] ?>" />
            <button type="submit" class="btn btn-sm" style="background:rgba(255,255,255,0.18); color:#fff; border:1px solid rgba(255,255,255,0.3);">
              <?= !empty($isWatchlisted) ? '★ Imehifadhiwa (Ondoa)' : '☆ Hifadhi Watchlist' ?>
            </button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel">
      <h3>Kuhusu Ofa Hii</h3>
      <p style="white-space:pre-line; color:var(--dark-2); margin-bottom:0;"><?= View::e($product['description']) ?></p>
      <div class="trust-strip">
        <span>✓ Uhakiki wa Ubora</span>
        <span>✓ Malipo Salama</span>
        <span>✓ Kamisheni Papo Hapo</span>
      </div>
    </div>

    <?php if (!empty($currentUser) && in_array($currentUser['role'], ['affiliate', 'admin'], true)): ?>
      <?php
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $hopLink = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8080') . '/hop?aff=' . urlencode($currentUser['ref_code']) . '&pid=' . (int)$product['id'];
        $waText = rawurlencode("Angalia ofa hii nzuri: " . $product['title'] . " — " . $hopLink);
        $avgPayout = $product['commission_type'] === 'fixed'
          ? (float)$product['commission_value']
          : round(((float)$product['price'] * (float)$product['commission_value']) / 100, 0);
      ?>
      <div class="panel" style="background:linear-gradient(180deg, #ecfdf5, #ffffff); border-color:#a7f3d0;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
          <h3 style="margin:0; color:var(--emerald-text);">Affiliate Promote Kit</h3>
          <span class="badge badge-comm">Unapata <?= View::money($avgPayout) ?> / Sale</span>
        </div>
        <div class="form-row">
          <label>HopLink Yako (60-Day Tracking)</label>
          <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <input type="text" class="input" value="<?= View::e($hopLink) ?>" readonly style="flex:1; min-width:200px;" />
            <button type="button" class="btn" onclick="copyAffiliateLink('<?= View::e($hopLink) ?>', this)">Copy HopLink</button>
            <a href="https://wa.me/?text=<?= $waText ?>" target="_blank" class="btn btn-emerald">WhatsApp</a>
          </div>
        </div>
        <?php if (!empty($product['affiliate_tools'])): ?>
          <div class="form-row" style="margin-bottom:0;">
            <label>Promo Swipe (Copy &amp; Paste)</label>
            <div style="font-size:0.88rem; background:#fff; padding:12px; border-radius:10px; border:1px solid #d1fae5; white-space:pre-line;"><?= View::e($product['affiliate_tools']) ?></div>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="panel">
      <h3>Maoni ya Wanunuzi &amp; Promoters (<?= count($reviews ?? []) ?>)</h3>
      <form method="post" action="/product/review" style="background:#f8fafc; padding:14px; border-radius:12px; border:1px solid var(--border); margin-bottom:16px;">
        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>" />
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:10px;">
          <?php if (empty($currentUser)): ?>
            <div class="form-row" style="margin:0;"><label>Jina Lako</label><input type="text" name="reviewer_name" class="input" required placeholder="Mf. Asha" /></div>
          <?php endif; ?>
          <div class="form-row" style="margin:0;">
            <label>Kiwango (Nyota)</label>
            <select name="rating" class="input">
              <option value="5">★★★★★ (5/5 Bora Sana)</option>
              <option value="4">★★★★☆ (4/5 Nzuri)</option>
              <option value="3">★★★☆☆ (3/5 Wastani)</option>
              <option value="2">★★☆☆☆ (2/5 Chini)</option>
              <option value="1">★☆☆☆☆ (1/5 Mbaya)</option>
            </select>
          </div>
        </div>
        <div class="form-row" style="margin-top:10px;"><label>Maoni Yako</label><textarea name="comment" class="input" rows="2" required placeholder="Andika uzoefu wako na bidhaa hii..."></textarea></div>
        <button type="submit" class="btn btn-sm">Tuma Maoni</button>
      </form>

      <?php if (empty($reviews)): ?>
        <p style="color:var(--muted); margin:0;">Bado hakuna maoni. Kuwa wa kwanza kutoa maoni!</p>
      <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:10px;">
          <?php foreach ($reviews as $rev): ?>
            <div style="border-bottom:1px solid var(--border); padding-bottom:10px;">
              <div style="display:flex; justify-content:space-between; align-items:center;">
                <strong><?= View::e($rev['reviewer_name']) ?></strong>
                <span style="color:#d97706; font-weight:700;"><?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?></span>
              </div>
              <p style="margin:4px 0 0; font-size:0.9rem; color:var(--dark-2);"><?= View::e($rev['comment']) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <aside class="sticky-card">
    <div class="panel" style="border-top:4px solid var(--primary);">
      <div style="display:flex; justify-content:space-between; align-items:flex-end; margin-bottom:14px;">
        <div>
          <div class="metric-label">Bei ya Ofa</div>
          <div class="price-big"><?= View::money($product['price']) ?></div>
        </div>
        <span class="badge badge-comm">
          <?= $product['commission_type'] === 'fixed' ? View::money($product['commission_value']) . ' Comm' : ((float)$product['commission_value'] . '% Comm') ?>
        </span>
      </div>

      <form method="post" action="/order">
        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>" />
        <input type="hidden" name="tid" value="<?= View::e($_GET['tid'] ?? ($_COOKIE['md_aff_tid'] ?? '')) ?>" />

        <div class="form-row">
          <label>Jina Lako Kamili</label>
          <input type="text" name="buyer_name" class="input" required placeholder="Mf. Asha Hassan" />
        </div>
        <div class="form-row">
          <label>Namba ya Simu</label>
          <input type="text" name="buyer_phone" class="input" required placeholder="07XXXXXXXX" />
        </div>
        <div class="form-row">
          <label>Mahali Ulipo (Mkoa / Mtaa)</label>
          <input type="text" name="buyer_location" class="input" placeholder="Dar es Salaam..." />
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
          <div class="form-row">
            <label>Idadi</label>
            <input type="number" id="qtyInput" name="quantity" class="input" value="1" min="1" max="<?= max(1, (int)$product['stock_qty']) ?>"
              oninput="recalcOrderTotal(<?= (float)$product['price'] ?>, <?= (float)($product['bump_price'] ?? 0) ?>)" />
          </div>
          <div class="form-row">
            <label>Promo Code (Hiari)</label>
            <input type="text" name="ref_code" class="input" value="<?= View::e($activeRef) ?>" placeholder="JUMA10" />
          </div>
        </div>

        <?php if (!empty($product['bump_title']) && (float)($product['bump_price'] ?? 0) > 0): ?>
          <label style="display:flex; gap:10px; align-items:flex-start; background:#fffbeb; border:2px dashed #f59e0b; border-radius:12px; padding:12px; margin-bottom:14px; cursor:pointer;">
            <input type="checkbox" id="bumpCheckbox" name="bump_added" value="1" style="margin-top:4px;"
              onchange="recalcOrderTotal(<?= (float)$product['price'] ?>, <?= (float)$product['bump_price'] ?>)" />
            <span style="font-size:0.86rem;">
              <strong style="color:#92400e;">Ndiyo! Ongeza <?= View::e($product['bump_title']) ?></strong><br />
              <span style="color:#78350f;">Kwa nyongeza ya <strong>+<?= View::money($product['bump_price']) ?></strong> pekee.</span>
            </span>
          </label>
        <?php endif; ?>

        <div style="background:#f8fafc; border:1px solid var(--border); border-radius:12px; padding:12px; margin-bottom:14px;">
          <div class="summary-row">
            <span>Jumla ya Malipo</span>
            <strong id="liveTotal" style="font-size:1.1rem; color:var(--primary);"><?= View::money($product['price']) ?></strong>
          </div>
        </div>

        <div class="form-row">
          <label>Njia ya Malipo</label>
          <select name="payment_method" class="input">
            <option value="mpesa">M-Pesa (Lipa Papo Hapo)</option>
            <option value="tigopesa">Tigo Pesa / Mixx by Yas</option>
            <option value="airtelmoney">Airtel Money</option>
            <option value="azampay">AzamPay / Card Checkout</option>
            <option value="cod">Lipia Ukipokea (Cash on Delivery)</option>
          </select>
        </div>

        <button type="submit" class="btn btn-emerald btn-block">Kamilisha Oda Sasa</button>
      </form>
    </div>
  </aside>
</div>
