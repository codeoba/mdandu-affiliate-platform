<?php use App\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
  <h2 style="margin:0;">Hariri Ofa — <?= View::e($product['title']) ?></h2>
  <a href="/merchant" class="btn btn-outline btn-sm">&larr; Rudi Vendor Studio</a>
</div>

<div class="panel">
  <form method="post" action="/merchant/product/edit" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= View::e($csrf) ?>" />
    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>" />

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
      <div class="form-row"><label>Jina la Ofa / Bidhaa</label><input type="text" name="title" class="input" value="<?= View::e($product['title']) ?>" required /></div>
      <div class="form-row"><label>Kundi (Category)</label><input type="text" name="category" class="input" value="<?= View::e($product['category']) ?>" /></div>
      <div class="form-row"><label>Bei (TZS)</label><input type="number" name="price" class="input" value="<?= (float)$product['price'] ?>" required min="500" step="500" /></div>
      <div class="form-row"><label>Stock</label><input type="number" name="stock_qty" class="input" value="<?= (int)$product['stock_qty'] ?>" required min="0" /></div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
      <div class="form-row">
        <label>Aina ya Bidhaa</label>
        <select name="product_type" class="input">
          <option value="digital" <?= ($product['product_type'] ?? 'physical') === 'digital' ? 'selected' : '' ?>>Digital</option>
          <option value="physical" <?= ($product['product_type'] ?? 'physical') === 'physical' ? 'selected' : '' ?>>Physical</option>
        </select>
      </div>
      <div class="form-row">
        <label>Aina ya Kamisheni</label>
        <select name="commission_type" class="input">
          <option value="percent" <?= $product['commission_type'] === 'percent' ? 'selected' : '' ?>>Asilimia (%)</option>
          <option value="fixed" <?= $product['commission_type'] === 'fixed' ? 'selected' : '' ?>>Kiasi Maalum (TZS)</option>
        </select>
      </div>
      <div class="form-row"><label>Kamisheni (% au TZS)</label><input type="number" name="commission_value" class="input" value="<?= (float)$product['commission_value'] ?>" required min="1" /></div>
      <div class="form-row">
        <label>Billing Cycle</label>
        <select name="billing_cycle" class="input">
          <option value="one_time" <?= $product['billing_cycle'] === 'one_time' ? 'selected' : '' ?>>One-Time</option>
          <option value="monthly" <?= $product['billing_cycle'] === 'monthly' ? 'selected' : '' ?>>Monthly</option>
          <option value="yearly" <?= $product['billing_cycle'] === 'yearly' ? 'selected' : '' ?>>Yearly</option>
        </select>
      </div>
      <div class="form-row"><label>Recurring Rebill %</label><input type="number" name="recurring_percent" class="input" value="<?= (float)$product['recurring_percent'] ?>" min="0" max="80" /></div>
    </div>

    <div class="form-row"><label>Maelezo ya Ofa</label><textarea name="description" class="input" rows="3"><?= View::e($product['description']) ?></textarea></div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px;">
      <div class="form-row"><label>Order Bump Title</label><input type="text" name="bump_title" class="input" value="<?= View::e($product['bump_title'] ?? '') ?>" /></div>
      <div class="form-row"><label>Order Bump Price (TZS)</label><input type="number" name="bump_price" class="input" value="<?= (float)($product['bump_price'] ?? 0) ?>" min="0" step="500" /></div>
      <div class="form-row"><label>Badilisha Picha (Hiari)</label><input type="file" name="product_image" class="input" accept=".jpg,.jpeg,.png,.webp" /></div>
      <div class="form-row"><label>Badilisha Faili la Digital (Hiari)</label><input type="file" name="digital_file" class="input" accept=".pdf,.zip,.mp4,.mp3,.txt,.epub" /></div>
    </div>

    <div class="form-row"><label><input type="checkbox" name="auto_license_key" value="1" <?= !empty($product['auto_license_key']) ? 'checked' : '' ?> /> Tengeneza License Key otomatiki (Digital)</label></div>
    <div class="form-row"><label>Affiliate Promo Swipes</label><textarea name="affiliate_tools" class="input" rows="2"><?= View::e($product['affiliate_tools'] ?? '') ?></textarea></div>

    <button type="submit" class="btn btn-emerald">Hifadhi Mabadiliko ya Bidhaa</button>
  </form>
</div>
