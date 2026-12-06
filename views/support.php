<?php use App\View; ?>

<h2 style="margin-top:0;">Kituo cha Msaada (Support Tickets)</h2>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:18px;">
  <div class="panel">
    <h3 style="margin-top:0;">Fungua Tiketi Mpya ya Msaada</h3>
    <form method="post" action="/support/create">
      <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
      <div class="form-row"><label>Kichwa cha Tatizo / Swali</label><input type="text" name="subject" class="input" required placeholder="Mf. Malipo yangu hayajaingia" /></div>
      <div class="form-row"><label>Maelezo Kamili</label><textarea name="message" class="input" rows="4" required placeholder="Eleza tatizo lako kwa undani..."></textarea></div>
      <button type="submit" class="btn btn-emerald">Tuma Tiketi</button>
    </form>
  </div>

  <div class="panel">
    <h3 style="margin-top:0;">Tiketi Zako (<?= count($tickets) ?>)</h3>
    <?php if (empty($tickets)): ?>
      <p style="color:var(--muted);">Hujafungua tiketi yoyote ya msaada bado.</p>
    <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:12px;">
        <?php foreach ($tickets as $t): ?>
          <div style="border:1px solid var(--border); border-radius:12px; padding:12px; background:#f8fafc;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
              <strong><?= View::e($t['subject']) ?></strong>
              <span class="badge <?= $t['status'] === 'answered' ? 'badge-completed' : '' ?>"><?= strtoupper(View::e($t['status'])) ?></span>
            </div>
            <p style="margin:6px 0; font-size:0.88rem; color:var(--dark-2);"><?= View::e($t['message']) ?></p>
            <?php if (!empty($t['admin_reply'])): ?>
              <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:8px 10px; font-size:0.86rem; color:#065f46;">
                <strong>Jibu la Admin:</strong> <?= View::e($t['admin_reply']) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
