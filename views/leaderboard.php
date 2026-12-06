<?php use App\View; ?>

<section class="hero" style="margin-bottom:24px;">
  <div class="hero-content">
    <span class="hero-tag">Top Promoters &amp; Bonus Pool</span>
    <h1>Mashindano ya Wa-Affiliate Bora</h1>
    <p>Uza bidhaa zaidi kupitia HopLinks au Short-Links zako, shinda nafasi za juu na gawana <strong>Monthly Bonus Pool</strong> ya mwezi huu!</p>
  </div>
  <div class="hero-stats">
    <div class="stat-pill">
      <span>Monthly Bonus Pool</span>
      <strong style="color:#6ee7b7;"><?= View::money((float)$bonusPool) ?></strong>
    </div>
    <div class="stat-pill">
      <span>Top Promoters</span>
      <strong><?= count($leaders) ?></strong>
    </div>
  </div>
</section>

<div class="panel">
  <h3>Top 10 Promoters (Kwa Kamisheni &amp; Mauzo Yaliyokamilika)</h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nafasi</th>
          <th>Promoter</th>
          <th>Tier</th>
          <th>Ref Code</th>
          <th>Clicks</th>
          <th>Mauzo</th>
          <th>Kamisheni Iliyoingia</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($leaders)): ?>
          <tr><td colspan="7" style="text-align:center; color:var(--muted); padding:28px;">Bado hakuna mauzo yaliyokamilika mwezi huu. Kuwa wa kwanza kushika namba #1!</td></tr>
        <?php else: ?>
          <?php foreach ($leaders as $idx => $row): ?>
            <?php
              $rank = $idx + 1;
              $rankBg = $rank === 1 ? 'background:#fef3c7; color:#92400e;' : ($rank === 2 ? 'background:#e2e8f0; color:#334155;' : ($rank === 3 ? 'background:#ffedd5; color:#9a3412;' : 'background:#f1f5f9; color:#475569;'));
              $tier = \App\CommissionEngine::getAffiliateTier((float)$row['total_earned']);
            ?>
            <tr>
              <td><span class="badge" style="<?= $rankBg ?>">#<?= $rank ?></span></td>
              <td><strong><?= View::e($row['name']) ?></strong></td>
              <td><span class="badge" style="background:<?= $tier['bg'] ?>; color:<?= $tier['fg'] ?>;"><?= $tier['name'] ?></span></td>
              <td><code><?= View::e($row['ref_code']) ?></code></td>
              <td><?= number_format((int)$row['total_clicks']) ?></td>
              <td><strong><?= number_format((int)$row['total_sales']) ?></strong></td>
              <td><strong style="color:var(--emerald-text);"><?= View::money((float)$row['total_earned']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
