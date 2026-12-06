<?php use App\View; $tier = \App\CommissionEngine::getAffiliateTier((float)($user['total_earned'] ?? 0)); ?>

<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
  <div style="display:flex; align-items:center; gap:14px;">
    <?php if (!empty($user['avatar_url'])): ?>
      <img src="<?= View::e($user['avatar_url']) ?>" alt="Avatar" style="width:64px; height:64px; border-radius:50%; object-fit:cover; border:2px solid var(--primary);" />
    <?php else: ?>
      <div style="width:64px; height:64px; border-radius:50%; background:linear-gradient(135deg,#6366f1,#10b981); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.5rem; font-weight:800;">
        <?= strtoupper(substr((string)$user['name'], 0, 1)) ?>
      </div>
    <?php endif; ?>
    <div>
      <h2 style="margin:0;"><?= View::e($user['name']) ?></h2>
      <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-top:4px;">
        <span class="badge"><?= strtoupper(View::e($user['role'])) ?></span>
        <?php if (in_array($user['role'], ['affiliate', 'admin'], true)): ?>
          <span class="badge" style="background:<?= $tier['bg'] ?>; color:<?= $tier['fg'] ?>;"><?= $tier['name'] ?> Tier</span>
        <?php endif; ?>
        <span style="font-size:0.86rem; color:var(--muted);">Ref Code: <code><?= View::e($user['ref_code']) ?></code></span>
      </div>
    </div>
  </div>
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a href="/my-orders" class="btn btn-outline btn-sm">Oda Zangu (<?= count($myOrders) ?>)</a>
    <?php if (in_array($user['role'], ['affiliate', 'admin'], true)): ?>
      <a href="/affiliate" class="btn btn-sm">Affiliate Dashboard</a>
    <?php endif; ?>
    <?php if (in_array($user['role'], ['merchant', 'admin'], true)): ?>
      <a href="/merchant" class="btn btn-emerald btn-sm">Vendor Studio</a>
    <?php endif; ?>
  </div>
</div>

<div class="kpi-row">
  <div class="kpi"><div class="kpi-label">Wallet Balance</div><div class="kpi-val" style="color:var(--emerald-text);"><?= View::money($user['wallet_balance']) ?></div></div>
  <div class="kpi"><div class="kpi-label">Total Earned</div><div class="kpi-val"><?= View::money($user['total_earned']) ?></div></div>
  <div class="kpi"><div class="kpi-label">Njia ya Malipo</div><div class="kpi-val" style="font-size:1.1rem;"><?= View::e($user['payout_method'] ?: 'M-Pesa') ?></div></div>
  <div class="kpi"><div class="kpi-label">Mahali</div><div class="kpi-val" style="font-size:1.1rem;"><?= View::e($user['location'] ?: '-') ?></div></div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:18px;">
  <div class="panel">
    <h3 style="margin-top:0;">Hariri Wasifu &amp; Mipangilio ya Malipo</h3>
    <form method="post" action="/profile/update" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
      <div class="form-row"><label>Jina Kamili / Jina la Biashara</label><input type="text" name="name" class="input" value="<?= View::e($user['name']) ?>" required /></div>
      <div class="form-row"><label>Barua Pepe (Haiwezi kubadilishwa)</label><input type="email" class="input" value="<?= View::e($user['email']) ?>" disabled /></div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
        <div class="form-row"><label>Namba ya Simu</label><input type="text" name="phone" class="input" value="<?= View::e($user['phone']) ?>" /></div>
        <div class="form-row"><label>Mkoa / Mahali</label><input type="text" name="location" class="input" value="<?= View::e($user['location'] ?? '') ?>" placeholder="Dar es Salaam" /></div>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
        <div class="form-row">
          <label>Njia ya Kupokea Malipo</label>
          <select name="payout_method" class="input">
            <?php foreach (['M-Pesa', 'Tigo Pesa', 'Airtel Money', 'Bank'] as $pm): ?>
              <option value="<?= $pm ?>" <?= ($user['payout_method'] ?? 'M-Pesa') === $pm ? 'selected' : '' ?>><?= $pm ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row"><label>Namba / Akaunti ya Malipo</label><input type="text" name="payout_account" class="input" value="<?= View::e($user['payout_account'] ?? '') ?>" placeholder="07XXXXXXXX" /></div>
      </div>
      <div class="form-row"><label>Maelezo Mafupi (Bio)</label><textarea name="bio" class="input" rows="2" placeholder="Eleza biashara yako au uzoefu wako..."><?= View::e($user['bio'] ?? '') ?></textarea></div>
      <div class="form-row"><label>Badilisha Picha ya Wasifu (Avatar - JPG/PNG/WEBP)</label><input type="file" name="avatar" class="input" accept=".jpg,.jpeg,.png,.webp" /></div>
      <button type="submit" class="btn btn-emerald">Hifadhi Mabadiliko</button>
    </form>
  </div>

  <div class="panel">
    <h3 style="margin-top:0;">Usalama &amp; Badilisha Nenosiri</h3>
    <form method="post" action="/profile/password">
      <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
      <div class="form-row"><label>Nenosiri la Sasa</label><input type="password" name="current_password" class="input" required /></div>
      <div class="form-row"><label>Nenosiri Jipya (Herufi 6+)</label><input type="password" name="new_password" class="input" required minlength="6" /></div>
      <div class="form-row"><label>Thibitisha Nenosiri Jipya</label><input type="password" name="confirm_password" class="input" required minlength="6" /></div>
      <button type="submit" class="btn">Sasisha Nenosiri</button>
    </form>

    <?php if (!empty($user['api_key'])): ?>
      <div style="margin-top:20px; padding-top:16px; border-top:1px solid var(--border);">
        <h4 style="margin:0 0 6px;">Merchant API Key</h4>
        <code style="display:block; padding:8px 10px; background:#f8fafc; border:1px solid var(--border); border-radius:8px; word-break:break-all;"><?= View::e($user['api_key']) ?></code>
      </div>
    <?php endif; ?>
  </div>
</div>
