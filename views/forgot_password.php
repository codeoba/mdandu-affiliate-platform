<?php use App\View; ?>

<div class="panel" style="max-width:460px; margin:28px auto; border-top:4px solid var(--primary);">
  <h2 style="margin-top:0;">Weka Upya Nenosiri (Reset Password)</h2>
  <p style="color:var(--muted); font-size:0.88rem; margin-top:0;">Weka barua pepe na namba ya simu uliyosajili kuthibitisha umiliki wa akaunti.</p>
  <form method="post" action="/forgot-password">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <div class="form-row"><label>Barua Pepe (Email)</label><input type="email" name="email" class="input" required /></div>
    <div class="form-row"><label>Namba ya Simu Iliyosajiliwa</label><input type="text" name="phone" class="input" required placeholder="07XXXXXXXX" /></div>
    <div class="form-row"><label>Nenosiri Jipya (Herufi 6+)</label><input type="password" name="new_password" class="input" required minlength="6" /></div>
    <button type="submit" class="btn btn-block">Badilisha Nenosiri</button>
  </form>
  <div style="margin-top:12px; text-align:center; font-size:0.88rem;">
    <a href="/login" style="color:var(--primary);">&larr; Rudi Kwenye Login</a>
  </div>
</div>
