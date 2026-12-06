<?php use App\View; ?>

<div class="panel" style="max-width:460px; margin:28px auto;">
  <h2>Ingia Kwenye Akaunti</h2>
  <form method="post" action="/login">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <div class="form-row">
      <label>Barua Pepe (Email)</label>
      <input type="email" name="email" class="input" required />
    </div>
    <div class="form-row">
      <label>Nenosiri (Password)</label>
      <input type="password" name="password" class="input" required />
    </div>
    <button type="submit" class="btn" style="width:100%;">Ingia</button>
  </form>
  <div style="display:flex; justify-content:space-between; margin-top:12px; font-size:0.88rem; flex-wrap:wrap; gap:8px;">
    <a href="/register" style="color:var(--primary); font-weight:600;">Huna akaunti? Jisajili Bure</a>
    <a href="/forgot-password" style="color:var(--muted);">Umesahau nenosiri?</a>
  </div>
  <div style="margin-top:14px; padding-top:12px; border-top:1px solid var(--border); font-size:0.85rem; color:var(--muted);">
    <strong>Akaunti za Majaribio (Demo):</strong><br />
    Affiliate: <code>affiliate@mdandu.co.tz</code> / <code>Affiliate123!</code><br />
    Merchant: <code>merchant@mdandu.co.tz</code> / <code>Merchant123!</code><br />
    Admin: <code>admin@mdandu.co.tz</code> / <code>Admin123!</code>
  </div>
</div>
