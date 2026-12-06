<?php
use App\View;
$mTab = trim((string)($_GET['tab'] ?? 'orders'));
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
  <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
    <h2 style="margin:0;">Vendor Studio — <?= View::e($user['name']) ?></h2>
    <a href="/store/<?= urlencode($user['ref_code']) ?>" target="_blank" class="btn btn-outline btn-sm">Public Storefront</a>
  </div>
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a href="/export/csv?type=orders" class="btn btn-outline btn-sm">Export Orders CSV</a>
    <a href="/export/csv?type=ledger" class="btn btn-outline btn-sm">Export Ledger CSV</a>
  </div>
</div>

<div class="kpi-row">
  <div class="kpi"><div class="kpi-label">Wallet Balance</div><div class="kpi-val" style="color:var(--emerald-text);"><?= View::money($user['wallet_balance']) ?></div></div>
  <div class="kpi"><div class="kpi-label">Total Net Revenue</div><div class="kpi-val"><?= View::money($user['total_earned']) ?></div></div>
  <div class="kpi"><div class="kpi-label">Active Offers</div><div class="kpi-val"><?= count($products) ?></div></div>
</div>

<nav class="dash-tabs">
  <a href="/merchant?tab=orders" class="<?= $mTab === 'orders' ? 'active' : '' ?>">Orders &amp; Abandoned Carts</a>
  <a href="/merchant?tab=offers" class="<?= $mTab === 'offers' ? 'active' : '' ?>">Offers &amp; Product Builder</a>
  <a href="/merchant?tab=marketing" class="<?= $mTab === 'marketing' ? 'active' : '' ?>">Promo Assets &amp; Subscriptions</a>
  <a href="/merchant?tab=api" class="<?= $mTab === 'api' ? 'active' : '' ?>">Developer REST API</a>
</nav>

<?php if ($mTab === 'offers'): ?>
<div class="panel">
  <h3>Chapisha Ofa Mpya (ClickBank Offer Builder)</h3>
  <form method="post" action="/merchant/product" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
      <div class="form-row"><label>Jina la Ofa / Bidhaa</label><input type="text" name="title" class="input" required /></div>
      <div class="form-row"><label>Kundi (Category)</label><input type="text" name="category" class="input" value="E-Business & Marketing" /></div>
      <div class="form-row"><label>Bei (TZS)</label><input type="number" name="price" class="input" required min="500" step="500" /></div>
      <div class="form-row"><label>Stock</label><input type="number" name="stock_qty" class="input" required min="1" value="999" /></div>
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
      <div class="form-row">
        <label>Aina ya Bidhaa</label>
        <select name="product_type" class="input"><option value="digital">Digital (Instant Delivery / License)</option><option value="physical">Physical (Usafirishaji)</option></select>
      </div>
      <div class="form-row">
        <label>Aina ya Kamisheni</label>
        <select name="commission_type" class="input"><option value="percent">Asilimia (%)</option><option value="fixed">Kiasi Maalum (TZS)</option></select>
      </div>
      <div class="form-row"><label>Kamisheni ya Mwanzo (% au TZS)</label><input type="number" name="commission_value" class="input" required min="1" value="50" /></div>
      <div class="form-row">
        <label>Billing Cycle</label>
        <select name="billing_cycle" class="input"><option value="one_time">One-Time</option><option value="monthly">Recurring (Monthly)</option><option value="yearly">Recurring (Yearly)</option></select>
      </div>
      <div class="form-row"><label>Recurring Rebill %</label><input type="number" name="recurring_percent" class="input" min="0" max="80" value="0" /></div>
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; align-items:end;">
      <div class="form-row"><label>Picha ya Bidhaa (JPG/PNG/WEBP)</label><input type="file" name="product_image" class="input" accept=".jpg,.jpeg,.png,.webp" /></div>
      <div class="form-row"><label>Faili la Digital (PDF/ZIP/MP4 - Hiari)</label><input type="file" name="digital_file" class="input" accept=".pdf,.zip,.mp4,.mp3,.txt,.epub" /></div>
      <div class="form-row"><label><input type="checkbox" name="auto_license_key" value="1" checked /> Tengeneza License Key otomatiki (Digital)</label></div>
    </div>
    <div class="form-row"><label>Maelezo ya Ofa</label><textarea name="description" class="input" rows="2"></textarea></div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
      <div class="form-row"><label>Order Bump Title (Hiari)</label><input type="text" name="bump_title" class="input" placeholder="Mf. Bonus Templates / Express Delivery" /></div>
      <div class="form-row"><label>Order Bump Price (TZS)</label><input type="number" name="bump_price" class="input" min="0" step="500" value="0" /></div>
      <div class="form-row"><label>JV Partner Email (Hiari)</label><input type="email" name="jv_email" class="input" placeholder="partner@email.com" /></div>
      <div class="form-row"><label>JV Share % (0-80%)</label><input type="number" name="jv_share_percent" class="input" min="0" max="80" value="0" /></div>
    </div>
    <div class="form-row"><label>Affiliate Promo Swipes (Maelezo ya kusaidia Promoters kuuza)</label><textarea name="affiliate_tools" class="input" rows="2" placeholder="Andika tangazo fupi la WhatsApp au TikTok ambalo Promoters watacopy..."></textarea></div>
    <button type="submit" class="btn">Chapisha Ofa Sokoni</button>
  </form>
</div>
<?php endif; ?>

<?php if ($mTab === 'orders'): ?>
<div class="panel">
  <h3>Oda za Wateja (Thibitisha Mauzo Ili Kulipa Kamisheni)</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Oda</th><th>Bidhaa &amp; Mnunuzi</th><th>Promoter</th><th>Jumla / Net</th><th>Hali</th><th>Hatua</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong>#<?= View::e($o['order_code']) ?></strong></td>
            <td><?= View::e($o['product_title']) ?> (x<?= (int)$o['quantity'] ?>)<br /><small><?= View::e($o['buyer_name']) ?> · <?= View::e($o['buyer_phone']) ?></small></td>
            <td><?= $o['affiliate_name'] ? View::e($o['affiliate_name']) . ' (' . View::money($o['commission_amount']) . ')' : 'Direct' ?></td>
            <td><?= View::money($o['gross_amount']) ?><br /><small>Net: <strong><?= View::money($o['merchant_net']) ?></strong></small></td>
            <td><span class="badge badge-<?= View::e($o['status']) ?>"><?= View::e($o['status']) ?></span></td>
            <td>
              <?php if (in_array($o['status'], ['pending', 'shipped'], true)): ?>
                <form method="post" action="/merchant/order/complete" style="display:inline;">
                  <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>" />
                  <button type="submit" class="btn btn-emerald btn-sm">Thibitisha &amp; Lipa</button>
                </form>
                <form method="post" action="/merchant/order/cancel" style="display:inline;">
                  <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>" />
                  <button type="submit" class="btn btn-danger btn-sm">Ghairi</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($mTab === 'marketing'): ?>
<div class="panel">
  <h3>Promo Assets Vault (Mabango, Video &amp; Swipes kwa Ma-Affiliate)</h3>
  <form method="post" action="/merchant/asset" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; align-items:end; margin-bottom:16px;">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <div class="form-row" style="margin:0;">
      <label>Bidhaa</label>
      <select name="product_id" class="input" required>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int)$p['id'] ?>"><?= View::e($p['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row" style="margin:0;">
      <label>Aina</label>
      <select name="asset_type" class="input"><option value="swipe">Swipe Text</option><option value="banner">Banner URL</option><option value="video">Promo Video URL</option></select>
    </div>
    <div class="form-row" style="margin:0;"><label>Kichwa</label><input type="text" name="title" class="input" required placeholder="Mf. WhatsApp Script #2" /></div>
    <div class="form-row" style="margin:0;"><label>Maudhui / URL</label><input type="text" name="content" class="input" required placeholder="Andika tangazo au weka link..." /></div>
    <button type="submit" class="btn">Ongeza Asset</button>
  </form>
  <?php if (!empty($promoAssets)): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Bidhaa</th><th>Aina</th><th>Kichwa</th><th>Maudhui</th></tr></thead>
        <tbody>
          <?php foreach ($promoAssets as $pa): ?>
            <tr>
              <td><?= View::e($pa['product_title']) ?></td>
              <td><span class="badge"><?= strtoupper(View::e($pa['asset_type'])) ?></span></td>
              <td><strong><?= View::e($pa['title']) ?></strong></td>
              <td style="max-width:340px; white-space:pre-line; font-size:0.86rem;"><?= View::e($pa['content']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <h3>Recurring Subscriptions (Malipo Endelevu)</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Mteja</th><th>Bidhaa</th><th>Kiasi / Cycle</th><th>Cycles</th><th>Hali</th><th>Hatua</th></tr></thead>
      <tbody>
        <?php if (empty($subscriptions)): ?>
          <tr><td colspan="6" style="text-align:center; color:var(--muted); padding:20px;">Bado hakuna subscription zinazoendelea.</td></tr>
        <?php else: ?>
          <?php foreach ($subscriptions as $sub): ?>
            <tr>
              <td><strong><?= View::e($sub['buyer_name']) ?></strong><br /><small><?= View::e($sub['buyer_phone']) ?></small></td>
              <td><?= View::e($sub['product_title']) ?></td>
              <td><?= View::money((float)$sub['amount']) ?> / <?= View::e($sub['billing_cycle']) ?></td>
              <td><strong><?= (int)$sub['cycles_paid'] ?></strong></td>
              <td><span class="badge badge-completed"><?= View::e($sub['status']) ?></span></td>
              <td>
                <?php if ($sub['status'] === 'active'): ?>
                  <form method="post" action="/merchant/subscription/renew" style="display:inline;">
                    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                    <input type="hidden" name="subscription_id" value="<?= (int)$sub['id'] ?>" />
                    <button type="submit" class="btn btn-emerald btn-sm">Renew Cycle</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($mTab === 'orders'): ?>
<div class="panel">
  <h3>Abandoned Checkouts (Wateja Ambao Hawajakamilisha Malipo)</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Oda</th><th>Mnunuzi</th><th>Bidhaa</th><th>Kiasi</th><th>Njia</th><th>Hatua</th></tr></thead>
      <tbody>
        <?php if (empty($abandonedCarts)): ?>
          <tr><td colspan="6" style="text-align:center; color:var(--muted); padding:20px;">Hakuna abandoned checkouts kwa sasa.</td></tr>
        <?php else: ?>
          <?php foreach ($abandonedCarts as $ac): ?>
            <tr>
              <td><strong>#<?= View::e($ac['order_code']) ?></strong></td>
              <td><?= View::e($ac['buyer_name']) ?> (<?= View::e($ac['buyer_phone']) ?>)</td>
              <td><?= View::e($ac['product_title']) ?></td>
              <td><?= View::money((float)$ac['gross_amount']) ?></td>
              <td><?= strtoupper(View::e($ac['payment_method'])) ?></td>
              <td>
                <form method="post" action="/merchant/abandoned/remind" style="display:inline;">
                  <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                  <input type="hidden" name="order_id" value="<?= (int)$ac['id'] ?>" />
                  <button type="submit" class="btn btn-sm">Tuma Ukumbusho</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($mTab === 'api'): ?>
<div class="panel" style="background:#f8fafc;">
  <h3>Developer REST API (Unganisha Duka Lako la Nje / WooCommerce)</h3>
  <p style="margin:0 0 8px; font-size:0.88rem; color:var(--muted);">Tumia API Key hii kwenye header <code>X-Api-Key</code> kutuma oda kwenda <code>POST /api/v1/orders</code>:</p>
  <code style="display:inline-block; padding:8px 12px; background:#fff; border:1px solid var(--border); border-radius:8px; font-weight:700;"><?= View::e($user['api_key'] ?? '') ?></code>
</div>
<?php endif; ?>

<?php if ($mTab === 'offers'): ?>
<div class="panel">
  <h3>Bidhaa Zako Sokoni (Manage Offers)</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ofa</th><th>Bei</th><th>Stock</th><th>Mauzo</th><th>Hali</th><th>Hatua</th></tr></thead>
      <tbody>
        <?php foreach ($products as $mp): ?>
          <tr>
            <td><strong><?= View::e($mp['title']) ?></strong><br /><small style="color:var(--muted);"><?= View::e($mp['category']) ?> · <?= strtoupper(View::e($mp['product_type'] ?? 'physical')) ?></small></td>
            <td><?= View::money((float)$mp['price']) ?></td>
            <td><?= (int)$mp['stock_qty'] ?></td>
            <td><?= (int)$mp['total_sales'] ?></td>
            <td><span class="badge <?= (int)$mp['is_active'] === 1 ? 'badge-completed' : 'badge-cancelled' ?>"><?= (int)$mp['is_active'] === 1 ? 'Active' : 'Paused' ?></span></td>
            <td style="display:flex; gap:6px; flex-wrap:wrap;">
              <a href="/merchant/product/edit?id=<?= (int)$mp['id'] ?>" class="btn btn-outline btn-sm">Hariri</a>
              <form method="post" action="/merchant/product/toggle" style="display:inline;">
                <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                <input type="hidden" name="product_id" value="<?= (int)$mp['id'] ?>" />
                <button type="submit" class="btn btn-sm"><?= (int)$mp['is_active'] === 1 ? 'Sitisha' : 'Washa' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
