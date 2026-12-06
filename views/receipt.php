<?php use App\View; ?>

<div style="max-width:620px; margin:24px auto;">
  <div class="panel" style="border-top:4px solid var(--primary);">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
      <h2 style="margin:0;">Risiti ya Oda #<?= View::e($order['order_code']) ?></h2>
      <span class="badge badge-<?= View::e($order['status']) ?>"><?= strtoupper(View::e($order['status'])) ?></span>
    </div>

    <div style="background:#f8fafc; border:1px solid var(--border); border-radius:12px; padding:16px; margin:16px 0;">
      <div class="summary-row"><span>Bidhaa</span><strong><?= View::e($order['product_title']) ?> (x<?= (int)$order['quantity'] ?>)</strong></div>
      <div class="summary-row"><span>Mnunuzi</span><strong><?= View::e($order['buyer_name']) ?> · <?= View::e($order['buyer_phone']) ?></strong></div>
      <div class="summary-row"><span>Njia ya Malipo</span><strong><?= strtoupper(View::e($order['payment_method'])) ?> (<?= strtoupper(View::e($order['payment_status'])) ?>)</strong></div>
      <?php if (!empty($order['gateway_ref'])): ?>
        <div class="summary-row"><span>Gateway Ref</span><code><?= View::e($order['gateway_ref']) ?></code></div>
      <?php endif; ?>
      <div class="summary-row" style="margin-top:8px; padding-top:8px; border-top:1px solid var(--border);">
        <span>Jumla</span>
        <strong style="font-size:1.2rem; color:var(--primary);"><?= View::money((float)$order['gross_amount']) ?></strong>
      </div>
    </div>

    <?php if ($order['status'] === 'completed' && ($order['product_type'] ?? 'physical') === 'digital'): ?>
      <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:12px; padding:16px; margin-bottom:14px;">
        <h3 style="margin-top:0; color:var(--emerald-text);">Digital Product Delivery</h3>
        <?php if (!empty($order['license_key'])): ?>
          <p style="margin:6px 0;">License Key Yako: <code style="font-size:1rem; font-weight:700; background:#fff; padding:4px 8px; border-radius:6px;"><?= View::e($order['license_key']) ?></code></p>
        <?php endif; ?>
        <?php if (!empty($order['download_token'])): ?>
          <a href="/download/<?= View::e($order['download_token']) ?>" class="btn btn-emerald" style="margin-top:8px;">Pakua Bidhaa / Certificate Sasa</a>
        <?php endif; ?>
      </div>
    <?php elseif ($order['status'] !== 'completed' && ($order['payment_method'] ?? 'cod') !== 'cod'): ?>
      <a href="/pay/checkout?code=<?= urlencode($order['order_code']) ?>" class="btn btn-emerald btn-block">Endelea na Malipo</a>
    <?php endif; ?>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:12px;">
      <button type="button" class="btn btn-sm" onclick="window.print()">Chapisha / Print Invoice (PDF)</button>
      <a href="/" class="btn btn-outline btn-sm">&larr; Rudi Marketplace</a>
    </div>
  </div>

  <?php if ($order['status'] !== 'cancelled'): ?>
    <div class="panel" style="margin-top:16px;">
      <h3 style="margin-top:0;">Omba Refund / Fungua Dispute</h3>
      <p style="font-size:0.86rem; color:var(--muted); margin-top:0;">Kama kuna tatizo na bidhaa au malipo, wasilisha ombi la ukaguzi kwa Admin.</p>
      <form method="post" action="/order/dispute">
        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
        <input type="hidden" name="order_code" value="<?= View::e($order['order_code']) ?>" />
        <div class="form-row"><label>Namba Yako ya Simu (Uthibitisho)</label><input type="text" name="buyer_phone" class="input" required placeholder="07XXXXXXXX" /></div>
        <div class="form-row"><label>Sababu ya Dispute / Refund</label><textarea name="reason" class="input" rows="2" required placeholder="Eleza tatizo..."></textarea></div>
        <button type="submit" class="btn btn-danger btn-sm">Wasilisha Dispute</button>
      </form>
    </div>
  <?php endif; ?>
</div>
