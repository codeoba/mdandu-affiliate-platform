<?php use App\View; ?>

<div class="panel" style="max-width:620px; margin:28px auto; border-top:4px solid var(--primary);">
  <h2 style="margin-top:0;">Fungua Akaunti Bure — MdanduBank</h2>
  <p style="color:var(--muted); margin-top:0; font-size:0.92rem;">Jiunge kama Promoter, Mfanyabiashara, au Mnunuzi ndani ya sekunde 30.</p>
  <form method="post" action="/register">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:12px;">
      <div class="form-row">
        <label>Jina Kamili / Jina la Duka</label>
        <input type="text" name="name" class="input" required placeholder="Mf. Asha Juma" />
      </div>
      <div class="form-row">
        <label>Barua Pepe (Email)</label>
        <input type="email" name="email" class="input" required placeholder="asha@email.com" />
      </div>
      <div class="form-row">
        <label>Namba ya Simu (WhatsApp / Malipo)</label>
        <input type="text" name="phone" class="input" required placeholder="07XXXXXXXX" />
      </div>
      <div class="form-row">
        <label>Mkoa / Mahali Ulipo</label>
        <input type="text" name="location" class="input" placeholder="Mf. Dar es Salaam" />
      </div>
    </div>

    <div class="form-row">
      <label>Aina ya Akaunti</label>
      <select name="role" class="input">
        <option value="affiliate">Affiliate / Promoter (Uza bidhaa za watu upate kamisheni)</option>
        <option value="merchant">Mfanyabiashara / Merchant (Weka bidhaa zako ziuzwe na wengi)</option>
        <option value="buyer">Mnunuzi wa Kawaida (Nunua &amp; fuatilia oda zako)</option>
      </select>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px;">
      <div class="form-row">
        <label>Njia ya Kupokea Malipo (Hiari)</label>
        <select name="payout_method" class="input">
          <option value="M-Pesa">M-Pesa</option>
          <option value="Tigo Pesa">Tigo Pesa</option>
          <option value="Airtel Money">Airtel Money</option>
          <option value="Bank">Bank Transfer</option>
        </select>
      </div>
      <div class="form-row">
        <label>Namba ya Malipo (Hiari)</label>
        <input type="text" name="payout_account" class="input" placeholder="07XXXXXXXX" />
      </div>
      <div class="form-row">
        <label>Sponsor Code (Hiari)</label>
        <input type="text" name="sponsor_code" class="input" value="<?= View::e($sponsor ?? '') ?>" placeholder="Mf. JUMA10" />
      </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:12px;">
      <div class="form-row">
        <label>Nenosiri (Herufi 6+)</label>
        <input type="password" name="password" class="input" required minlength="6" />
      </div>
      <div class="form-row">
        <label>Thibitisha Nenosiri</label>
        <input type="password" name="confirm_password" class="input" required minlength="6" />
      </div>
    </div>

    <label style="display:flex; gap:8px; align-items:center; font-size:0.86rem; color:var(--muted); margin-bottom:14px;">
      <input type="checkbox" required checked /> Ninakubali vigezo na masharti ya MdanduBank Affiliate Network.
    </label>

    <button type="submit" class="btn btn-emerald" style="width:100%;">Jisajili Sasa</button>
  </form>
  <div style="margin-top:14px; text-align:center; font-size:0.9rem;">
    Tayari una akaunti? <a href="/login" style="color:var(--primary); font-weight:600;">Ingia Hapa</a>
  </div>
</div>
