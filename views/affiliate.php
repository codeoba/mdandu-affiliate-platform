<?php
use App\View;
$myTier = \App\CommissionEngine::getAffiliateTier((float)($user['total_earned'] ?? 0));
$aTab = trim((string)($_GET['tab'] ?? 'overview'));
?>

<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
  <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
    <h2 style="margin:0;">Affiliate Analytics — <?= View::e($user['name']) ?></h2>
    <span class="badge" style="background:<?= $myTier['bg'] ?>; color:<?= $myTier['fg'] ?>; font-size:0.85rem; padding:6px 12px;"><?= $myTier['name'] ?> Tier</span>
    <a href="/store/<?= urlencode($user['ref_code']) ?>" target="_blank" class="btn btn-outline btn-sm">Public Storefront</a>
  </div>
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a href="/export/csv?type=orders" class="btn btn-outline btn-sm">Orders CSV</a>
    <a href="/export/csv?type=ledger" class="btn btn-outline btn-sm">Ledger CSV</a>
    <a href="/export/csv?type=payouts" class="btn btn-outline btn-sm">Payouts CSV</a>
  </div>
</div>

<div class="kpi-row">
  <div class="kpi">
    <div class="kpi-label">Affiliate ID (Ref Code)</div>
    <div class="kpi-val" style="color:var(--primary);"><?= View::e($user['ref_code']) ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label">Available Balance</div>
    <div class="kpi-val" style="color:var(--emerald-text);"><?= View::money($user['wallet_balance']) ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label">Hop Count / Conversions</div>
    <div class="kpi-val"><?= (int)$clicks ?> / <?= (int)$completedCount ?> (<?= $conversionRate ?>%)</div>
  </div>
  <div class="kpi">
    <div class="kpi-label">EPC (Earnings / Click)</div>
    <div class="kpi-val"><?= View::money($epc) ?></div>
  </div>
  <div class="kpi">
    <div class="kpi-label">Tier-2 Team Earnings</div>
    <div class="kpi-val" style="color:var(--primary);"><?= View::money($tier2Earned ?? 0) ?></div>
  </div>
</div>

<nav class="dash-tabs">
  <a href="/affiliate?tab=overview" class="<?= $aTab === 'overview' ? 'active' : '' ?>">Analytics &amp; Sales</a>
  <a href="/affiliate?tab=links" class="<?= $aTab === 'links' ? 'active' : '' ?>">HopLinks &amp; Short-Links</a>
  <a href="/affiliate?tab=assets" class="<?= $aTab === 'assets' ? 'active' : '' ?>">Promo Assets Vault</a>
  <a href="/affiliate?tab=payouts" class="<?= $aTab === 'payouts' ? 'active' : '' ?>">Wallet &amp; Payouts</a>
</nav>

<?php if ($aTab === 'overview'): ?>
<?php if (!empty($tidBreakdown)): ?>
  <div class="panel">
    <h3>Campaign Sub-ID (TID) Performance</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Tracking ID (TID)</th><th>Hops (Clicks)</th><th>Sales</th><th>Commission Earned</th></tr></thead>
        <tbody>
          <?php foreach ($tidBreakdown as $tb): ?>
            <tr>
              <td><code><?= View::e($tb['tid']) ?></code></td>
              <td><?= (int)$tb['clicks'] ?></td>
              <td><?= (int)$tb['sales'] ?></td>
              <td><strong style="color:var(--emerald);"><?= View::money($tb['earned']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <h3>Mapato ya Siku 7 Zilizopita (7-Day Commission Trend)</h3>
  <div class="chart-bars">
    <?php foreach ($days as $d): ?>
      <div class="chart-col" title="<?= View::money($d['amount']) ?>">
        <div class="chart-bar" style="height: <?= (int)$d['pct'] ?>%;"></div>
        <span class="chart-lbl"><?= View::e($d['label']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <h3>Mauzo Kupitia HopLinks Zako</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Oda</th><th>Bidhaa</th><th>Jumla</th><th>Kamisheni Yako</th><th>Hali</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong>#<?= View::e($o['order_code']) ?></strong></td>
            <td><?= View::e($o['product_title']) ?> (x<?= (int)$o['quantity'] ?>)</td>
            <td><?= View::money($o['gross_amount']) ?></td>
            <td><strong style="color:var(--emerald-text);"><?= View::money($o['commission_amount']) ?></strong></td>
            <td><span class="badge badge-<?= View::e($o['status']) ?>"><?= View::e($o['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($aTab === 'links'): ?>
<?php $inviteLink = $baseUrl . '/register?sponsor=' . urlencode($user['ref_code']); ?>
<div class="panel" style="background:linear-gradient(135deg, #eef2ff, #ffffff); border-color:#c7d2fe;">
  <h3>Alika Promoters Wengine (Tier-2 Sub-Affiliate Override 5%)</h3>
  <p style="margin-top:0; font-size:0.9rem; color:var(--muted);">Kila Promoter atakayejiunga kupitia link hii akifanya mauzo, unapata <strong>5% ya ziada</strong> bila kupunguza kamisheni yake!</p>
  <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
    <input type="text" class="input" value="<?= View::e($inviteLink) ?>" readonly style="flex:1; min-width:220px;" />
    <button type="button" class="btn" onclick="copyAffiliateLink('<?= View::e($inviteLink) ?>', this)">Copy Invite Link</button>
  </div>
  <?php if (!empty($subAffiliates)): ?>
    <div style="font-size:0.86rem;">
      <strong>Timu Yako (<?= count($subAffiliates) ?>):</strong>
      <?php foreach ($subAffiliates as $sa): ?>
        <span class="badge" style="margin-left:4px;"><?= View::e($sa['name']) ?> (<?= View::e($sa['ref_code']) ?>)</span>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="panel">
  <h3>Marketplace HopLinks (Chagua Ofa &amp; Tangaza)</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Ofa / Bidhaa</th>
          <th>Gravity</th>
          <th>Avg Payout</th>
          <th>HopLink &amp; Swipe</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <?php
            $hopLink = $baseUrl . '/hop?aff=' . urlencode($user['ref_code']) . '&pid=' . (int)$p['id'];
            $payout = $p['commission_type'] === 'fixed'
              ? (float)$p['commission_value']
              : round(((float)$p['price'] * (float)$p['commission_value']) / 100, 0);
            $wa = rawurlencode("Angalia ofa hii: " . $p['title'] . " — " . $hopLink);
          ?>
          <tr>
            <td><strong><?= View::e($p['title']) ?></strong><br /><small style="color:var(--muted);"><?= View::e($p['merchant_name']) ?></small></td>
            <td><span class="badge badge-gravity"><?= number_format((float)$p['gravity_score'], 1) ?></span></td>
            <td><strong style="color:var(--emerald-text);"><?= View::money($payout) ?></strong></td>
            <td style="display:flex; gap:6px; flex-wrap:wrap;">
              <button type="button" class="btn btn-sm" onclick="copyAffiliateLink('<?= View::e($hopLink) ?>', this)">Copy HopLink</button>
              <a href="https://wa.me/?text=<?= $wa ?>" target="_blank" class="btn btn-emerald btn-sm">WhatsApp</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($aTab === 'assets'): ?>
<div class="panel">
  <h3>Affiliate Academy &amp; Promo Assets Vault</h3>
  <p style="margin:0 0 12px; color:var(--muted); font-size:0.9rem;">Pakua na copy matangazo yaliyoandaliwa tayari (Swipes, Banners &amp; Video VSL) kukuza mauzo yako.</p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Bidhaa</th><th>Aina</th><th>Kichwa</th><th>Maudhui</th><th>Hatua</th></tr></thead>
      <tbody>
        <?php if (empty($promoAssets)): ?>
          <tr><td colspan="5" style="text-align:center; color:var(--muted); padding:20px;">Hakuna promo assets zilizoongezwa bado.</td></tr>
        <?php else: ?>
          <?php foreach ($promoAssets as $pa): ?>
            <tr>
              <td><strong><?= View::e($pa['product_title']) ?></strong></td>
              <td><span class="badge"><?= strtoupper(View::e($pa['asset_type'])) ?></span></td>
              <td><?= View::e($pa['title']) ?></td>
              <td style="max-width:340px; font-size:0.86rem;"><?= View::e($pa['content']) ?></td>
              <td>
                <?php if ($pa['asset_type'] === 'swipe'): ?>
                  <button type="button" class="btn btn-sm" onclick='copyAffiliateLink(<?= json_encode($pa["content"]) ?>, this)'>Copy Swipe</button>
                <?php else: ?>
                  <a href="<?= View::e($pa['content']) ?>" target="_blank" class="btn btn-emerald btn-sm">Fungua</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($aTab === 'payouts'): ?>
<?php if (!empty($subscriptions)): ?>
<div class="panel">
  <h3>Recurring Subscriptions Zako (Kamisheni za Kila Mwezi)</h3>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Bidhaa</th><th>Mnunuzi</th><th>Kiasi</th><th>Cycles Paid</th><th>Hali</th></tr></thead>
      <tbody>
        <?php foreach ($subscriptions as $sub): ?>
          <tr>
            <td><strong><?= View::e($sub['product_title']) ?></strong></td>
            <td><?= View::e($sub['buyer_name']) ?></td>
            <td><?= View::money((float)$sub['amount']) ?> / <?= View::e($sub['billing_cycle']) ?></td>
            <td><strong><?= (int)$sub['cycles_paid'] ?></strong></td>
            <td><span class="badge badge-completed"><?= View::e($sub['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>

<?php if ($aTab === 'links'): ?>
<div class="panel">
  <h3>Branded Short-Links (/go/slug) &amp; QR Code Generator</h3>
  <p style="margin:0 0 12px; color:var(--muted); font-size:0.9rem;">Tengeneza link fupi nzuri kwa ajili ya Instagram Bio, TikTok, WhatsApp au mabango (QR Code).</p>
  <form method="post" action="/affiliate/short-link" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; align-items:end; margin-bottom:16px;">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <div class="form-row" style="margin:0;">
      <label>Chagua Bidhaa</label>
      <select name="product_id" class="input" required>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int)$p['id'] ?>"><?= View::e($p['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row" style="margin:0;">
      <label>Jina la Link (Slug - Hiari)</label>
      <input type="text" name="slug" class="input" placeholder="mf. powerbank-juma" pattern="[a-zA-Z0-9_-]+" />
    </div>
    <div class="form-row" style="margin:0;">
      <label>Campaign TID (Hiari)</label>
      <input type="text" name="tid" class="input" placeholder="mf. tiktok_bio" />
    </div>
    <button type="submit" class="btn">Unda Short-Link</button>
  </form>

  <?php if (!empty($shortLinks)): ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Short-Link</th><th>Bidhaa</th><th>TID</th><th>Clicks</th><th>Vitendo &amp; QR</th></tr></thead>
        <tbody>
          <?php foreach ($shortLinks as $sl): ?>
            <?php $fullShort = $baseUrl . '/go/' . $sl['slug']; ?>
            <tr>
              <td><code>/go/<?= View::e($sl['slug']) ?></code></td>
              <td><?= View::e($sl['product_title']) ?></td>
              <td><?= $sl['tid'] !== '' ? View::e($sl['tid']) : '<span style="color:var(--muted);">-</span>' ?></td>
              <td><strong><?= (int)$sl['clicks'] ?></strong></td>
              <td style="display:flex; gap:6px; flex-wrap:wrap;">
                <button type="button" class="btn btn-sm" onclick="copyAffiliateLink('<?= View::e($fullShort) ?>', this)">Copy</button>
                <button type="button" class="btn btn-emerald btn-sm" onclick="showQrModal('<?= View::e($fullShort) ?>', '<?= View::e($sl['slug']) ?>')">QR Code</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div id="qr-modal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.65); z-index:999; align-items:center; justify-content:center; padding:16px;" onclick="if(event.target===this)this.style.display='none'">
  <div style="background:#fff; border-radius:16px; padding:24px; max-width:340px; width:100%; text-align:center; box-shadow:0 20px 40px rgba(0,0,0,0.2);">
    <h3 style="margin-top:0;">QR Code ya Short-Link</h3>
    <p id="qr-label" style="font-size:0.85rem; color:var(--muted); word-break:break-all;"></p>
    <img id="qr-img" src="" alt="QR Code" style="width:210px; height:210px; border:1px solid var(--border); border-radius:10px; padding:8px; background:#fff;" />
    <div style="margin-top:14px;">
      <button type="button" class="btn btn-sm" onclick="document.getElementById('qr-modal').style.display='none'">Funga</button>
    </div>
  </div>
</div>
<script>
function showQrModal(url, slug) {
  document.getElementById('qr-label').textContent = url;
  document.getElementById('qr-img').src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(url);
  document.getElementById('qr-modal').style.display = 'flex';
}
</script>
<?php endif; ?>

<?php if ($aTab === 'payouts'): ?>
<div class="panel">
  <h3>Omba Kutoa Pesa (Withdraw Earnings)</h3>
  <form method="post" action="/affiliate/payout">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
      <div class="form-row"><label>Kiasi (Min TZS 5,000)</label><input type="number" name="amount" class="input" min="5000" step="500" value="5000" required /></div>
      <div class="form-row"><label>Njia ya Malipo</label><select name="method" class="input"><option>M-Pesa</option><option>Tigo Pesa</option><option>Airtel Money</option><option>Bank</option></select></div>
      <div class="form-row"><label>Namba / Akaunti</label><input type="text" name="account" class="input" required placeholder="07XXXXXXXX" /></div>
    </div>
    <button type="submit" class="btn">Tuma Ombi la Malipo</button>
  </form>
</div>
<?php endif; ?>
