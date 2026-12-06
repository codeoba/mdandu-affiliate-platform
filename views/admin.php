<?php
use App\View;
$tab = $tab ?? 'overview';
$groups = [
  ['title' => 'Dashboard & Finance', 'items' => [
    ['id' => 'overview', 'label' => 'Overview & KPIs', 'badge' => 0],
    ['id' => 'payouts', 'label' => 'Payout Queue', 'badge' => (int)($stats['pending_payouts'] ?? 0)],
    ['id' => 'bonus', 'label' => 'Bonus Pool & Tier-2', 'badge' => 0],
  ]],
  ['title' => 'Users & Wallets', 'items' => [
    ['id' => 'users', 'label' => 'Users & KYC Badges', 'badge' => 0],
    ['id' => 'wallet', 'label' => 'Wallet Adjustment', 'badge' => 0],
  ]],
  ['title' => 'Marketplace & Orders', 'items' => [
    ['id' => 'products', 'label' => 'Product Moderation', 'badge' => 0],
    ['id' => 'orders', 'label' => 'Orders & Actions', 'badge' => 0],
  ]],
  ['title' => 'Trust & Safety', 'items' => [
    ['id' => 'disputes', 'label' => 'Disputes & Refunds', 'badge' => (int)($stats['open_disputes'] ?? 0)],
    ['id' => 'fraud', 'label' => 'Fraud Alerts', 'badge' => 0],
  ]],
  ['title' => 'Support & Comms', 'items' => [
    ['id' => 'tickets', 'label' => 'Support Tickets', 'badge' => (int)($stats['open_tickets'] ?? 0)],
    ['id' => 'notifications', 'label' => 'Notification Outbox', 'badge' => 0],
  ]],
  ['title' => 'System & Integrations', 'items' => [
    ['id' => 'pages', 'label' => 'Domain & Pages CMS', 'badge' => 0],
    ['id' => 'settings', 'label' => 'Fees & Gateway Keys', 'badge' => 0],
    ['id' => 'audit', 'label' => 'Admin Audit Logs', 'badge' => 0],
  ]],
];
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
  <h2 style="margin:0;">Admin Control Panel</h2>
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a href="/export/csv?type=orders" class="btn btn-outline btn-sm">Orders CSV</a>
    <a href="/export/csv?type=ledger" class="btn btn-outline btn-sm">Ledger CSV</a>
    <a href="/export/csv?type=payouts" class="btn btn-outline btn-sm">Payouts CSV</a>
  </div>
</div>

<div class="admin-shell">
  <aside class="admin-sidebar">
    <div class="admin-sidebar-head">Admin Navigation</div>
    <?php foreach ($groups as $g): ?>
      <?php
        $hasActive = false;
        foreach ($g['items'] as $it) {
          if ($it['id'] === $tab) { $hasActive = true; break; }
        }
      ?>
      <details class="admin-group" <?= $hasActive ? 'open' : '' ?>>
        <summary>
          <span><?= View::e($g['title']) ?></span>
          <span style="font-size:0.75rem; opacity:0.7;">▾</span>
        </summary>
        <div class="admin-subnav">
          <?php foreach ($g['items'] as $it): ?>
            <a href="/admin?tab=<?= View::e($it['id']) ?>" class="<?= $tab === $it['id'] ? 'active' : '' ?>">
              <span><?= View::e($it['label']) ?></span>
              <?php if ($it['badge'] > 0): ?>
                <span class="admin-pill"><?= $it['badge'] ?></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </details>
    <?php endforeach; ?>
  </aside>

  <div class="admin-main">
    <?php if ($tab === 'overview'): ?>
      <div class="kpi-row">
        <div class="kpi"><div class="kpi-label">Watumiaji Wote</div><div class="kpi-val"><?= $stats['users'] ?></div></div>
        <div class="kpi"><div class="kpi-label">Ma-Affiliate</div><div class="kpi-val"><?= $stats['affiliates'] ?></div></div>
        <div class="kpi"><div class="kpi-label">Wafanyabiashara</div><div class="kpi-val"><?= $stats['merchants'] ?></div></div>
        <div class="kpi"><div class="kpi-label">Mauzo (GMV)</div><div class="kpi-val"><?= View::money($stats['gmv']) ?></div></div>
        <div class="kpi"><div class="kpi-label">Kamisheni Zilizolipwa</div><div class="kpi-val"><?= View::money($stats['commissions_paid']) ?></div></div>
      </div>
      <div class="panel">
        <h3 style="margin-top:0;">Muhtasari wa Haraka</h3>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px;">
          <a href="/admin?tab=payouts" class="panel" style="margin:0; text-decoration:none; color:inherit; background:#f8fafc;">
            <div class="kpi-label">Pending Payouts</div>
            <strong style="font-size:1.4rem; color:var(--primary);"><?= (int)$stats['pending_payouts'] ?></strong>
          </a>
          <a href="/admin?tab=disputes" class="panel" style="margin:0; text-decoration:none; color:inherit; background:#f8fafc;">
            <div class="kpi-label">Open Disputes</div>
            <strong style="font-size:1.4rem; color:#dc2626;"><?= (int)$stats['open_disputes'] ?></strong>
          </a>
          <a href="/admin?tab=tickets" class="panel" style="margin:0; text-decoration:none; color:inherit; background:#f8fafc;">
            <div class="kpi-label">Open Support Tickets</div>
            <strong style="font-size:1.4rem; color:#d97706;"><?= (int)$stats['open_tickets'] ?></strong>
          </a>
        </div>
      </div>

    <?php elseif ($tab === 'payouts'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Maombi ya Kutoa Pesa (Payout Queue)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Mtumiaji</th><th>Kiasi</th><th>Njia / Akaunti</th><th>Hali</th><th>Hatua</th></tr></thead>
            <tbody>
              <?php foreach ($payouts as $po): ?>
                <tr>
                  <td><strong><?= View::e($po['user_name']) ?></strong> (<?= View::e($po['user_role']) ?>)</td>
                  <td><?= View::money($po['amount']) ?></td>
                  <td><?= View::e($po['method']) ?> — <?= View::e($po['account']) ?></td>
                  <td><span class="badge badge-<?= View::e($po['status']) ?>"><?= View::e($po['status']) ?></span></td>
                  <td>
                    <?php if ($po['status'] === 'pending'): ?>
                      <form method="post" action="/admin/payout" style="display:inline-flex; gap:6px;">
                        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                        <input type="hidden" name="payout_id" value="<?= (int)$po['id'] ?>" />
                        <button type="submit" name="action" value="paid" class="btn btn-sm">Lipa (Mark Paid)</button>
                        <button type="submit" name="action" value="rejected" class="btn btn-danger btn-sm">Kataa &amp; Rudisha</button>
                      </form>
                    <?php else: ?>
                      <?= View::e($po['admin_note']) ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'bonus'): ?>
      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px;">
        <div class="panel">
          <h3 style="margin-top:0;">Monthly Bonus Pool (TZS)</h3>
          <form method="post" action="/admin/bonus-pool" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:12px;">
            <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
            <input type="number" name="monthly_bonus_pool" value="<?= (float)($stats['bonus_pool'] ?? 250000) ?>" min="0" step="10000" class="input" style="max-width:170px;" />
            <button type="submit" class="btn btn-emerald">Sasisha Pool</button>
          </form>
          <form method="post" action="/admin/distribute-bonus">
            <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
            <button type="submit" class="btn btn-sm">Gawa Bonus Pool (Top 3 Sasa)</button>
          </form>
        </div>
        <div class="panel">
          <h3 style="margin-top:0;">Tier-2 Sub-Affiliate Override (%)</h3>
          <form method="post" action="/admin/tier2" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
            <input type="number" name="tier2_override_percent" value="<?= (float)($stats['tier2_override_pct'] ?? 5) ?>" min="0" max="20" step="0.5" class="input" style="max-width:160px;" />
            <button type="submit" class="btn">Hifadhi Tier-2 %</button>
          </form>
        </div>
      </div>

    <?php elseif ($tab === 'users'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Usimamizi wa Watumiaji &amp; Verified Badges (Users KYC)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Jina</th><th>Email / Simu</th><th>Role</th><th>Salio</th><th>Hali</th><th>Hatua</th></tr></thead>
            <tbody>
              <?php foreach ($usersList ?? [] as $u): ?>
                <tr>
                  <td><strong><?= View::e($u['name']) ?></strong><?= !empty($u['is_verified']) ? ' <span title="Verified" style="color:var(--emerald-text);">✓</span>' : '' ?><br /><small><code><?= View::e($u['ref_code']) ?></code></small></td>
                  <td><?= View::e($u['email']) ?><br /><small><?= View::e($u['phone']) ?></small></td>
                  <td><span class="badge"><?= strtoupper(View::e($u['role'])) ?></span></td>
                  <td><?= View::money((float)$u['wallet_balance']) ?></td>
                  <td><span class="badge <?= (int)$u['is_active'] === 1 ? 'badge-completed' : 'badge-cancelled' ?>"><?= (int)$u['is_active'] === 1 ? 'Active' : 'Banned' ?></span></td>
                  <td style="display:flex; gap:6px; flex-wrap:wrap;">
                    <form method="post" action="/admin/user/toggle-verified" style="display:inline;">
                      <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>" />
                      <button type="submit" class="btn btn-emerald btn-sm"><?= !empty($u['is_verified']) ? 'Ondoa ✓' : 'Verify ✓' ?></button>
                    </form>
                    <form method="post" action="/admin/user/toggle-active" style="display:inline;">
                      <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>" />
                      <button type="submit" class="btn btn-danger btn-sm"><?= (int)$u['is_active'] === 1 ? 'Ban' : 'Unban' ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'wallet'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Rekebisha Salio la Mtumiaji (Manual Wallet Credit / Debit)</h3>
        <form method="post" action="/admin/wallet/adjust" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; align-items:end;">
          <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
          <div class="form-row" style="margin:0;">
            <label>Chagua Mtumiaji</label>
            <select name="user_id" class="input" required>
              <?php foreach ($usersList ?? [] as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= View::e($u['name']) ?> (<?= View::money((float)$u['wallet_balance']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row" style="margin:0;">
            <label>Aina</label>
            <select name="adjust_type" class="input"><option value="credit">Ongeza Salio (Credit +)</option><option value="debit">Kata Salio (Debit -)</option></select>
          </div>
          <div class="form-row" style="margin:0;"><label>Kiasi (TZS)</label><input type="number" name="amount" class="input" required min="100" step="100" /></div>
          <div class="form-row" style="margin:0;"><label>Sababu / Maelezo</label><input type="text" name="note" class="input" required placeholder="Mf. Bonus maalum / Marekebisho" /></div>
          <button type="submit" class="btn btn-emerald">Tekeleza</button>
        </form>
      </div>

    <?php elseif ($tab === 'products'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Product Moderation (Bidhaa Zote Sokoni)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Ofa</th><th>Vendor</th><th>Bei</th><th>Mauzo</th><th>Gravity</th><th>Hali</th><th>Hatua</th></tr></thead>
            <tbody>
              <?php foreach ($productsList ?? [] as $pr): ?>
                <tr>
                  <td><strong><?= View::e($pr['title']) ?></strong><br /><small><?= View::e($pr['category']) ?></small></td>
                  <td><?= View::e($pr['merchant_name']) ?></td>
                  <td><?= View::money((float)$pr['price']) ?></td>
                  <td><?= (int)$pr['total_sales'] ?></td>
                  <td><span class="badge badge-gravity"><?= number_format((float)$pr['gravity_score'], 1) ?></span></td>
                  <td><span class="badge <?= (int)$pr['is_active'] === 1 ? 'badge-completed' : 'badge-cancelled' ?>"><?= (int)$pr['is_active'] === 1 ? 'Active' : 'Paused' ?></span></td>
                  <td>
                    <form method="post" action="/admin/product/toggle" style="display:inline;">
                      <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                      <input type="hidden" name="product_id" value="<?= (int)$pr['id'] ?>" />
                      <button type="submit" class="btn btn-sm"><?= (int)$pr['is_active'] === 1 ? 'Sitisha' : 'Washa' ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'orders'): ?>
      <div class="panel">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
          <h3 style="margin:0;">Oda Zote &amp; Hatua za Admin</h3>
          <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <?php foreach (['' => 'Zote', 'pending' => 'Pending', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $stVal => $stLbl): ?>
              <a href="/admin?tab=orders<?= $stVal !== '' ? '&status=' . $stVal : '' ?>" class="btn btn-sm <?= ($orderStatus ?? '') === $stVal ? '' : 'btn-outline' ?>"><?= $stLbl ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Oda</th><th>Bidhaa</th><th>Muuzaji</th><th>Promoter</th><th>Jumla</th><th>Hali</th><th>Hatua</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td>#<?= View::e($o['order_code']) ?></td>
                  <td><?= View::e($o['product_title']) ?></td>
                  <td><?= View::e($o['merchant_name']) ?></td>
                  <td><?= View::e($o['affiliate_name'] ?: '-') ?></td>
                  <td><?= View::money($o['gross_amount']) ?></td>
                  <td><span class="badge badge-<?= View::e($o['status']) ?>"><?= View::e($o['status']) ?></span></td>
                  <td style="display:flex; gap:6px; flex-wrap:wrap;">
                    <?php if (in_array($o['status'], ['pending', 'shipped'], true)): ?>
                      <form method="post" action="/admin/order/complete" style="display:inline;">
                        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>" />
                        <button type="submit" class="btn btn-emerald btn-sm">Complete</button>
                      </form>
                      <form method="post" action="/admin/order/cancel" style="display:inline;">
                        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>" />
                        <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'disputes'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Disputes &amp; Refund Queue (Ulinzi wa Mnunuzi)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Oda</th><th>Bidhaa</th><th>Mnunuzi</th><th>Sababu</th><th>Hali</th><th>Hatua</th></tr></thead>
            <tbody>
              <?php if (empty($disputes)): ?>
                <tr><td colspan="6" style="text-align:center; color:var(--muted); padding:20px;">Hakuna dispute iliyo wazi.</td></tr>
              <?php else: ?>
                <?php foreach ($disputes as $d): ?>
                  <tr>
                    <td><strong>#<?= View::e($d['order_code']) ?></strong></td>
                    <td><?= View::e($d['product_title']) ?> (<?= View::money((float)$d['gross_amount']) ?>)</td>
                    <td><?= View::e($d['buyer_phone']) ?></td>
                    <td><?= View::e($d['reason']) ?></td>
                    <td><span class="badge"><?= View::e($d['status']) ?></span></td>
                    <td>
                      <?php if ($d['status'] === 'open'): ?>
                        <form method="post" action="/admin/dispute" style="display:inline-flex; gap:6px;">
                          <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                          <input type="hidden" name="dispute_id" value="<?= (int)$d['id'] ?>" />
                          <button type="submit" name="action" value="approved_refund" class="btn btn-danger btn-sm">Approve Refund</button>
                          <button type="submit" name="action" value="rejected" class="btn btn-sm">Kataa</button>
                        </form>
                      <?php else: ?>
                        <?= View::e($d['admin_note']) ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'fraud'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Tahadhari za Udanganyifu (Anti-Fraud &amp; Self-Referral Alerts)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Oda</th><th>Affiliate</th><th>Sababu</th><th>IP Hash</th><th>Muda</th></tr></thead>
            <tbody>
              <?php if (empty($fraudAlerts)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--muted); padding:20px;">Hakuna tukio la udanganyifu lililoripotiwa.</td></tr>
              <?php else: ?>
                <?php foreach ($fraudAlerts as $fa): ?>
                  <tr>
                    <td>#<?= View::e($fa['order_code'] ?: '-') ?></td>
                    <td><?= View::e($fa['affiliate_name'] ?: '-') ?> (<code><?= View::e($fa['ref_code'] ?: '-') ?></code>)</td>
                    <td style="color:#b91c1c; font-weight:600;"><?= View::e($fa['reason']) ?></td>
                    <td><code><?= View::e($fa['ip_hash']) ?></code></td>
                    <td><?= date('Y-m-d H:i', (int)$fa['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'tickets'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Support Tickets (Msaada kwa Watumiaji)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Mtumiaji</th><th>Kichwa &amp; Ujumbe</th><th>Hali</th><th>Jibu la Admin</th></tr></thead>
            <tbody>
              <?php if (empty($tickets)): ?>
                <tr><td colspan="4" style="text-align:center; color:var(--muted); padding:20px;">Hakuna tiketi za msaada kwa sasa.</td></tr>
              <?php else: ?>
                <?php foreach ($tickets as $t): ?>
                  <tr>
                    <td><strong><?= View::e($t['user_name']) ?></strong><br /><small><?= View::e($t['user_role']) ?></small></td>
                    <td style="max-width:300px;"><strong><?= View::e($t['subject']) ?></strong><br /><small><?= View::e($t['message']) ?></small></td>
                    <td><span class="badge"><?= strtoupper(View::e($t['status'])) ?></span></td>
                    <td>
                      <form method="post" action="/admin/ticket/reply" style="display:flex; gap:6px; flex-wrap:wrap;">
                        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                        <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>" />
                        <input type="text" name="admin_reply" class="input" value="<?= View::e($t['admin_reply'] ?? '') ?>" placeholder="Andika jibu..." style="min-width:180px; padding:6px 10px;" required />
                        <button type="submit" class="btn btn-sm">Jibu</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'notifications'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Arifa za WhatsApp / SMS / Email (Notification Outbox)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Njia</th><th>Mpokeaji</th><th>Ujumbe</th><th>Hali</th><th>Muda</th></tr></thead>
            <tbody>
              <?php if (empty($notifications)): ?>
                <tr><td colspan="5" style="text-align:center; color:var(--muted); padding:20px;">Bado hakuna arifa zilizotumwa.</td></tr>
              <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                  <tr>
                    <td><span class="badge"><?= strtoupper(View::e($n['channel'])) ?></span></td>
                    <td><strong><?= View::e($n['recipient']) ?></strong></td>
                    <td style="max-width:380px; font-size:0.86rem;"><?= View::e($n['message']) ?></td>
                    <td><span class="badge badge-completed"><?= View::e($n['status']) ?></span></td>
                    <td><?= date('Y-m-d H:i', (int)$n['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($tab === 'pages'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Domain &amp; Site Branding Settings</h3>
        <form method="post" action="/admin/site-domain" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; align-items:end;">
          <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
          <div class="form-row" style="margin:0;"><label>Jina la Tovuti (Site Name)</label><input type="text" name="site_name" class="input" value="<?= View::e($stats['site_name'] ?? 'MdanduBank') ?>" required /></div>
          <div class="form-row" style="margin:0;"><label>Primary Domain URL</label><input type="url" name="site_domain" class="input" value="<?= View::e($stats['site_domain'] ?? 'http://localhost:8080') ?>" required placeholder="https://domainyako.com" /></div>
          <div class="form-row" style="margin:0;"><label>Tagline / SEO Description</label><input type="text" name="site_tagline" class="input" value="<?= View::e($stats['site_tagline'] ?? '') ?>" /></div>
          <div class="form-row" style="margin:0;"><label>Support Email</label><input type="email" name="support_email" class="input" value="<?= View::e($stats['support_email'] ?? '') ?>" /></div>
          <div class="form-row" style="margin:0;"><label>Support Phone</label><input type="text" name="support_phone" class="input" value="<?= View::e($stats['support_phone'] ?? '') ?>" /></div>
          <button type="submit" class="btn btn-emerald">Hifadhi Domain</button>
        </form>
      </div>

      <div class="panel">
        <h3 style="margin-top:0;">Unda / Hariri Ukurasa (Pages CMS)</h3>
        <form method="post" action="/admin/pages/save" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px;">
          <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
          <input type="hidden" name="page_id" id="cms_page_id" value="0" />
          <div class="form-row" style="margin:0;"><label>Page Slug (URL: /slug)</label><input type="text" name="slug" id="cms_slug" class="input" required placeholder="mf. contact-us" /></div>
          <div class="form-row" style="margin:0;"><label>Kichwa cha Ukurasa</label><input type="text" name="title" id="cms_title" class="input" required placeholder="Mf. Wasiliana Nasi" /></div>
          <div class="form-row" style="margin:0;"><label>SEO Meta Description</label><input type="text" name="meta_description" id="cms_meta" class="input" /></div>
          <div class="form-row" style="grid-column:1 / -1; margin:0;"><label>Maudhui ya Ukurasa</label><textarea name="content" id="cms_content" class="input" rows="4" required></textarea></div>
          <div style="grid-column:1 / -1; display:flex; gap:16px; flex-wrap:wrap; align-items:center;">
            <label><input type="checkbox" name="show_in_nav" id="cms_nav" value="1" /> Onyesha kwenye Navbar</label>
            <label><input type="checkbox" name="show_in_footer" id="cms_footer" value="1" checked /> Onyesha kwenye Footer</label>
            <label><input type="checkbox" name="is_published" id="cms_pub" value="1" checked /> Published</label>
            <button type="submit" class="btn">Hifadhi Ukurasa</button>
          </div>
        </form>
      </div>

      <div class="panel">
        <h3 style="margin-top:0;">Kurasa Zilizopo (<?= count($pagesList ?? []) ?>)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>URL / Slug</th><th>Kichwa</th><th>Maeneo</th><th>Hali</th><th>Hatua</th></tr></thead>
            <tbody>
              <?php foreach ($pagesList ?? [] as $pg): ?>
                <tr>
                  <td><a href="/<?= View::e($pg['slug']) ?>" target="_blank"><code>/<?= View::e($pg['slug']) ?></code></a></td>
                  <td><strong><?= View::e($pg['title']) ?></strong></td>
                  <td><?= !empty($pg['show_in_nav']) ? 'Navbar ' : '' ?><?= !empty($pg['show_in_footer']) ? 'Footer' : '' ?></td>
                  <td><span class="badge <?= !empty($pg['is_published']) ? 'badge-completed' : 'badge-cancelled' ?>"><?= !empty($pg['is_published']) ? 'Published' : 'Draft' ?></span></td>
                  <td style="display:flex; gap:6px;">
                    <button type="button" class="btn btn-sm" onclick='editCmsPage(<?= json_encode($pg) ?>)'>Hariri</button>
                    <form method="post" action="/admin/pages/delete" style="display:inline;">
                      <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                      <input type="hidden" name="page_id" value="<?= (int)$pg['id'] ?>" />
                      <button type="submit" class="btn btn-danger btn-sm">Futa</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <script>
      function editCmsPage(pg) {
        document.getElementById('cms_page_id').value = pg.id;
        document.getElementById('cms_slug').value = pg.slug;
        document.getElementById('cms_title').value = pg.title;
        document.getElementById('cms_meta').value = pg.meta_description || '';
        document.getElementById('cms_content').value = pg.content || '';
        document.getElementById('cms_nav').checked = Number(pg.show_in_nav) === 1;
        document.getElementById('cms_footer').checked = Number(pg.show_in_footer) === 1;
        document.getElementById('cms_pub').checked = Number(pg.is_published) === 1;
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      </script>

    <?php elseif ($tab === 'settings'): ?>
      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px; margin-bottom:16px;">
        <div class="panel">
          <h3 style="margin-top:0;">Kamisheni ya Mfumo (Platform Fee %)</h3>
          <form method="post" action="/admin/fee" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
            <input type="number" name="platform_fee_percent" value="<?= (float)$stats['platform_fee_pct'] ?>" min="0" max="30" step="0.5" class="input" style="max-width:160px;" />
            <button type="submit" class="btn">Hifadhi</button>
          </form>
        </div>
        <div class="panel">
          <h3 style="margin-top:0;">WhatsApp / SMS Webhook URL</h3>
          <form method="post" action="/admin/notifications-webhook" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
            <input type="url" name="notification_webhook_url" value="<?= View::e($stats['notification_webhook_url'] ?? '') ?>" placeholder="https://api.your-sms-gateway.com/send" class="input" style="flex:1; min-width:180px;" />
            <button type="submit" class="btn">Hifadhi</button>
          </form>
        </div>
      </div>
      <div class="panel">
        <h3 style="margin-top:0;">Live Payment Gateway API Keys (AzamPay / Selcom / M-Pesa)</h3>
        <form method="post" action="/admin/gateway-config" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; align-items:end;">
          <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
          <div class="form-row" style="margin:0;">
            <label>Gateway Mode</label>
            <select name="gateway_mode" class="input">
              <option value="sandbox" <?= ($stats['gateway_mode'] ?? 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox (Test)</option>
              <option value="live" <?= ($stats['gateway_mode'] ?? '') === 'live' ? 'selected' : '' ?>>Live Production</option>
            </select>
          </div>
          <div class="form-row" style="margin:0;"><label>AzamPay Client ID</label><input type="text" name="azampay_client_id" class="input" value="<?= View::e($stats['azampay_client_id'] ?? '') ?>" placeholder="Client ID..." /></div>
          <div class="form-row" style="margin:0;"><label>AzamPay API Key</label><input type="password" name="azampay_api_key" class="input" value="<?= View::e($stats['azampay_api_key'] ?? '') ?>" placeholder="API Key..." /></div>
          <div class="form-row" style="margin:0;"><label>M-Pesa / Lipa Namba</label><input type="text" name="mpesa_shortcode" class="input" value="<?= View::e($stats['mpesa_shortcode'] ?? '') ?>" placeholder="Shortcode..." /></div>
          <button type="submit" class="btn">Hifadhi Keys</button>
        </form>
      </div>

    <?php elseif ($tab === 'audit'): ?>
      <div class="panel">
        <h3 style="margin-top:0;">Admin Audit Logs (Kumbukumbu za Hatua za Admin)</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Admin</th><th>Hatua</th><th>Maelezo</th><th>Muda</th></tr></thead>
            <tbody>
              <?php if (empty($auditLogs)): ?>
                <tr><td colspan="4" style="text-align:center; color:var(--muted); padding:20px;">Bado hakuna kumbukumbu za ukaguzi.</td></tr>
              <?php else: ?>
                <?php foreach ($auditLogs as $al): ?>
                  <tr>
                    <td><strong><?= View::e($al['admin_name']) ?></strong></td>
                    <td><code><?= View::e($al['action']) ?></code></td>
                    <td><?= View::e($al['details']) ?></td>
                    <td><?= date('Y-m-d H:i', (int)$al['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
