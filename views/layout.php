<?php
use App\View;
$curPath = \App\Url::requestPath();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= View::e(($title ?? $siteConfig['name']) . ' — ' . $siteConfig['name']) ?></title>
  <?php if (!empty($metaDescription ?? $siteConfig['tagline'])): ?>
    <meta name="description" content="<?= View::e($metaDescription ?? $siteConfig['tagline']) ?>" />
  <?php endif; ?>
  <link rel="canonical" href="<?= View::e($siteConfig['domain'] . $curPath) ?>" />
  <link rel="stylesheet" href="/assets/app.css" />
</head>
<body>
  <header class="topbar">
    <div class="container topbar-inner">
      <div class="topbar-left">
        <a href="/" class="brand">
          <span class="brand-icon"><?= strtoupper(substr((string)$siteConfig['name'], 0, 1)) ?></span>
          <span><?= View::e($siteConfig['name']) ?></span>
        </a>
        <nav class="nav-links">
          <a href="/" class="<?= ($curPath === '/' || $curPath === '/marketplace') ? 'active' : '' ?>">Marketplace</a>
          <a href="/leaderboard" class="<?= $curPath === '/leaderboard' ? 'active' : '' ?>">Leaderboard</a>
          <?php if (!empty($currentUser)): ?>
            <a href="/dashboard" class="<?= in_array($curPath, ['/dashboard', '/affiliate', '/merchant', '/admin'], true) ? 'active' : '' ?>">Dashboard</a>
          <?php endif; ?>
        </nav>
      </div>

      <div class="topbar-right">
        <form method="get" action="/currency" class="currency-form">
          <select name="c" onchange="this.form.submit()" aria-label="Currency" class="currency-select">
            <?php foreach (\App\Currency::supported() as $cur): ?>
              <option value="<?= $cur ?>" <?= \App\Currency::current() === $cur ? 'selected' : '' ?>><?= $cur ?></option>
            <?php endforeach; ?>
          </select>
        </form>

        <?php if (!empty($currentUser)): ?>
          <details class="user-menu">
            <summary class="user-trigger">
              <?php if (!empty($currentUser['avatar_url'])): ?>
                <img src="<?= View::e($currentUser['avatar_url']) ?>" alt="" class="user-avatar-sm" />
              <?php else: ?>
                <span class="user-avatar-fallback"><?= strtoupper(substr((string)$currentUser['name'], 0, 1)) ?></span>
              <?php endif; ?>
              <span class="user-name"><?= View::e($currentUser['name']) ?></span>
              <span class="caret">▾</span>
            </summary>
            <div class="user-dropdown">
              <div class="user-dropdown-head">
                <strong><?= View::e($currentUser['name']) ?></strong>
                <small><?= strtoupper(View::e($currentUser['role'])) ?> · <code><?= View::e($currentUser['ref_code']) ?></code></small>
              </div>
              <a href="/dashboard">Dashboard</a>
              <a href="/profile">Wasifu &amp; Settings</a>
              <a href="/my-orders">Oda Zangu</a>
              <a href="/watchlist">Watchlist</a>
              <a href="/support">Support</a>
              <div class="dropdown-divider"></div>
              <a href="/logout" class="logout-link">Toka (Logout)</a>
            </div>
          </details>
        <?php else: ?>
          <a href="/login" class="btn btn-outline btn-sm">Ingia</a>
          <a href="/register" class="btn btn-sm">Anza Bure</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container main-wrap">
    <?php if (!empty($flashSuccess)): ?>
      <div class="alert alert-success"><?= View::e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if (!empty($flashError)): ?>
      <div class="alert alert-error"><?= View::e($flashError) ?></div>
    <?php endif; ?>

    <?= $content ?>
  </main>

  <footer class="footer">
    <div class="container footer-inner">
      <div class="footer-brand">
        <strong><?= View::e($siteConfig['name']) ?></strong>
        <p><?= View::e($siteConfig['tagline']) ?></p>
        <?php if (!empty($siteConfig['email']) || !empty($siteConfig['phone'])): ?>
          <small><?= View::e($siteConfig['email']) ?><?= !empty($siteConfig['phone']) ? ' · ' . View::e($siteConfig['phone']) : '' ?></small>
        <?php endif; ?>
      </div>
      <div class="footer-links">
        <a href="/">Marketplace</a>
        <a href="/leaderboard">Leaderboard</a>
        <?php foreach ($footerPages ?? [] as $fp): ?>
          <a href="/<?= View::e($fp['slug']) ?>"><?= View::e($fp['title']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
  </footer>
  <script src="/assets/app.js"></script>
</body>
</html>
