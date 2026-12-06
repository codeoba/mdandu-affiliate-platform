<?php use App\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
  <h2 style="margin:0;">Watchlist — Ofa Ulizohifadhi</h2>
  <a href="/" class="btn btn-outline btn-sm">&larr; Rudi Marketplace</a>
</div>

<div class="panel">
  <?php if (empty($items)): ?>
    <p style="text-align:center; color:var(--muted); padding:24px; margin:0;">Bado hujahifadhi bidhaa yoyote kwenye Watchlist yako.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ofa</th><th>Vendor</th><th>Bei</th><th>Gravity</th><th>Hatua</th></tr></thead>
        <tbody>
          <?php foreach ($items as $p): ?>
            <tr>
              <td><a href="/product?id=<?= (int)$p['id'] ?>" style="font-weight:700;"><?= View::e($p['title']) ?></a></td>
              <td><?= View::e($p['merchant_name']) ?><?= !empty($p['merchant_verified']) ? ' <span title="Verified">✓</span>' : '' ?></td>
              <td><?= View::money((float)$p['price']) ?></td>
              <td><span class="badge badge-gravity"><?= number_format((float)$p['gravity_score'], 1) ?></span></td>
              <td style="display:flex; gap:6px;">
                <a href="/product?id=<?= (int)$p['id'] ?>" class="btn btn-sm">Fungua</a>
                <form method="post" action="/watchlist/toggle" style="display:inline;">
                  <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
                  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>" />
                  <input type="hidden" name="back" value="/watchlist" />
                  <button type="submit" class="btn btn-danger btn-sm">Ondoa</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
