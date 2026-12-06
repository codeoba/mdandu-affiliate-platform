<?php use App\View; ?>

<div style="max-width:560px; margin:24px auto;">
  <div class="panel" style="border-top:4px solid var(--emerald);">
    <span class="badge badge-comm">Instant Mobile Money &amp; Gateway Checkout</span>
    <h2 style="margin:10px 0 6px;">Kamilisha Malipo — #<?= View::e($order['order_code']) ?></h2>
    <p style="color:var(--muted); margin-top:0;">Bidhaa: <strong><?= View::e($order['product_title']) ?></strong> (x<?= (int)$order['quantity'] ?>)</p>

    <div style="background:#f8fafc; border:1px solid var(--border); border-radius:12px; padding:16px; margin:16px 0;">
      <div class="summary-row"><span>Njia ya Malipo</span><strong><?= strtoupper(View::e($order['payment_method'])) ?></strong></div>
      <div class="summary-row"><span>Namba ya Simu</span><strong><?= View::e($order['buyer_phone']) ?></strong></div>
      <div class="summary-row"><span>Gateway Reference</span><code><?= View::e($gatewayRef) ?></code></div>
      <div class="summary-row" style="margin-top:8px; padding-top:8px; border-top:1px solid var(--border);">
        <span>Kiasi cha Kulipa</span>
        <strong style="font-size:1.25rem; color:var(--primary);"><?= View::money((float)$order['gross_amount']) ?></strong>
      </div>
    </div>

    <?php if ($order['payment_status'] === 'paid' || $order['status'] === 'completed'): ?>
      <div class="alert alert-success">Oda hii tayari imelipiwa!</div>
      <a href="/order/receipt?code=<?= urlencode($order['order_code']) ?>" class="btn btn-emerald btn-block">Fungua Risiti &amp; Download</a>
    <?php else: ?>
      <p style="font-size:0.88rem; color:var(--muted);">
        Katika mazingira ya live (AzamPay / Selcom / M-Pesa), mteja anapata USSD Push kwenye simu na webhook ya <code>POST /api/webhook/payment</code> inathibitisha malipo papo hapo. Kwa majaribio (Sandbox), bonyeza kitufe hapa chini:
      </p>
      <form method="post" action="/pay/confirm">
        <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
        <input type="hidden" name="order_code" value="<?= View::e($order['order_code']) ?>" />
        <input type="hidden" name="gateway_ref" value="<?= View::e($gatewayRef) ?>" />
        <button type="submit" class="btn btn-emerald btn-block">Thibitisha Malipo Sasa (Instant Sandbox)</button>
      </form>
      <div style="margin-top:10px; text-align:center;">
        <a href="/order/receipt?code=<?= urlencode($order['order_code']) ?>" style="font-size:0.86rem; color:var(--muted);">Angalia Risiti Baadaye</a>
      </div>
    <?php endif; ?>
  </div>
</div>
