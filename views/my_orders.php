<?php use App\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
  <h2 style="margin:0;">Oda Zangu (My Purchases)</h2>
  <a href="/profile" class="btn btn-outline btn-sm">&larr; Rudi Kwenye Wasifu</a>
</div>

<div class="panel">
  <p style="margin:0 0 14px; color:var(--muted); font-size:0.9rem;">Oda zote zilizowekwa kwa namba yako ya simu (<code><?= View::e($user['phone'] ?: '-') ?></code>).</p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Oda</th><th>Bidhaa</th><th>Jumla</th><th>Malipo</th><th>Hali</th><th>Risiti / Pakua</th></tr></thead>
      <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="6" style="text-align:center; color:var(--muted); padding:24px;">Bado hujafanya manunuzi yoyote kupitia namba hii.</td></tr>
        <?php else: ?>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><strong>#<?= View::e($o['order_code']) ?></strong><br /><small style="color:var(--muted);"><?= date('Y-m-d H:i', (int)$o['created_at']) ?></small></td>
              <td><?= View::e($o['product_title']) ?> (x<?= (int)$o['quantity'] ?>)</td>
              <td><?= View::money((float)$o['gross_amount']) ?></td>
              <td><?= strtoupper(View::e($o['payment_method'])) ?> (<?= strtoupper(View::e($o['payment_status'])) ?>)</td>
              <td><span class="badge badge-<?= View::e($o['status']) ?>"><?= View::e($o['status']) ?></span></td>
              <td style="display:flex; gap:6px; flex-wrap:wrap;">
                <a href="/order/receipt?code=<?= urlencode($o['order_code']) ?>" class="btn btn-sm">Risiti</a>
                <?php if ($o['status'] === 'completed' && !empty($o['download_token'])): ?>
                  <a href="/download/<?= View::e($o['download_token']) ?>" class="btn btn-emerald btn-sm">Pakua</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
