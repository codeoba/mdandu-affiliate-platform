<?php use App\View; ?>

<div style="max-width:820px; margin:20px auto;">
  <div class="panel" style="border-top:4px solid var(--primary); padding:28px;">
    <span class="badge" style="margin-bottom:8px;">/<?= View::e($page['slug']) ?></span>
    <h1 style="margin:6px 0 12px;"><?= View::e($page['title']) ?></h1>
    <?php if (!empty($page['meta_description'])): ?>
      <p style="color:var(--muted); font-size:1rem; margin-top:0; padding-bottom:14px; border-bottom:1px solid var(--border);"><?= View::e($page['meta_description']) ?></p>
    <?php endif; ?>
    <div style="white-space:pre-line; line-height:1.75; color:var(--dark-2); font-size:1rem; margin-top:16px;">
      <?= View::e($page['content']) ?>
    </div>
  </div>
</div>
