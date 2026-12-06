<?php use App\View; ?>
<div class="panel" style="max-width:520px; margin:40px auto; text-align:center;">
  <h2><?= View::e($title ?? 'Hitilafu') ?></h2>
  <p><?= View::e($message ?? 'Kuna tatizo limetokea.') ?></p>
  <a href="/" class="btn">Rudi Nyumbani</a>
</div>
