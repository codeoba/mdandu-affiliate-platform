<?php

declare(strict_types=1);

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Currency.php';
require __DIR__ . '/../src/Url.php';
require __DIR__ . '/../src/Notifier.php';
require __DIR__ . '/../src/PaymentGateway.php';
require __DIR__ . '/../src/CommissionEngine.php';

use App\CommissionEngine;
use App\Database;

$tmpDb = sys_get_temp_dir() . '/mdandu_aff_test_' . uniqid() . '.sqlite';
if (is_file($tmpDb)) {
    unlink($tmpDb);
}

$pdo = Database::connect($tmpDb);
Database::setConnection($pdo);

function assertTrue(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: $msg\n");
        exit(1);
    }
    echo "PASS: $msg\n";
}

// 1. Seed verification
$userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$prodCount = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
assertTrue($userCount === 5, 'Seed created 5 default users');
assertTrue($prodCount === 6, 'Seed created 6 default products');

// 2. Click tracking
$aff = CommissionEngine::trackClick('JUMA10', 1, 'hash123', 'TestAgent');
assertTrue($aff !== null && (int)$aff['id'] === 4, 'Click tracked for affiliate JUMA10');
$clicks = (int)$pdo->query('SELECT COUNT(*) FROM clicks WHERE affiliate_id = 4')->fetchColumn();
assertTrue($clicks === 1, 'Click persisted in clicks table');

// 3. Order creation with percent commission (Product 1: 60,000 * 2 = 120,000; 50% = 60,000; 5% fee = 6,000; net = 54,000)
$order = CommissionEngine::createOrder([
    'product_id' => 1,
    'quantity' => 2,
    'buyer_name' => 'Asha Test',
    'buyer_phone' => '0711223344',
    'buyer_location' => 'Dar es Salaam',
    'ref_code' => 'JUMA10',
]);
assertTrue((float)$order['gross_amount'] === 120000.0, 'Gross amount calculated accurately (120,000)');
assertTrue((float)$order['commission_amount'] === 60000.0, 'Percent commission calculated accurately (60,000)');
assertTrue((float)$order['merchant_net'] === 54000.0, 'Merchant net calculated accurately (54,000)');

// 4. Order completion -> Atomic commission + merchant credit + Gravity Score
$gravBefore = (float)$pdo->query('SELECT gravity_score FROM products WHERE id = 1')->fetchColumn();
CommissionEngine::completeOrderAndCreditCommission((int)$order['id'], 2, 'merchant');
$affBal = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 4')->fetchColumn();
$merchBal = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 2')->fetchColumn();
$gravAfter = (float)$pdo->query('SELECT gravity_score FROM products WHERE id = 1')->fetchColumn();
assertTrue($affBal === 60000.0, 'Affiliate wallet credited 60,000 TZS');
assertTrue($merchBal === 54000.0, 'Merchant wallet credited 54,000 TZS');
assertTrue($gravAfter > $gravBefore, 'ClickBank Gravity Score increased on completed affiliate sale');

// 5. Idempotency: completing same order twice must throw
$threw = false;
try {
    CommissionEngine::completeOrderAndCreditCommission((int)$order['id'], 2, 'merchant');
} catch (\Throwable $e) {
    $threw = true;
}
assertTrue($threw, 'Double-completion prevented (idempotency enforced)');

// 6. Payout request + rejection refund
$payoutId = CommissionEngine::requestPayout(4, 15000, 'M-Pesa', '0655000004');
$affBalAfterReq = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 4')->fetchColumn();
assertTrue($affBalAfterReq === 45000.0, 'Affiliate balance deducted to 45,000 after payout request');

CommissionEngine::processPayout($payoutId, 'rejected', 'Invalid number');
$affBalAfterReject = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 4')->fetchColumn();
assertTrue($affBalAfterReject === 60000.0, 'Affiliate balance refunded to 60,000 after payout rejection');

// 7. Cancel order restores stock
$order2 = CommissionEngine::createOrder([
    'product_id' => 4,
    'quantity' => 3,
    'buyer_name' => 'Musa Test',
    'buyer_phone' => '0722000000',
    'ref_code' => 'AMINA20',
]);
$stockAfterOrder = (int)$pdo->query('SELECT stock_qty FROM products WHERE id = 4')->fetchColumn();
assertTrue($stockAfterOrder === 37, 'Stock decremented from 40 to 37');
CommissionEngine::cancelOrder((int)$order2['id'], 3, 'merchant');
$stockAfterCancel = (int)$pdo->query('SELECT stock_qty FROM products WHERE id = 4')->fetchColumn();
assertTrue($stockAfterCancel === 40, 'Stock restored to 40 after order cancellation');

// 8. EPC Analytics
$analytics = CommissionEngine::getAffiliateAnalytics($pdo, 4);
assertTrue($analytics['epc'] === 60000.0, 'EPC calculated accurately (60,000 per click)');

// 9. Order Bump + Tier-2 Override + TID Tracking + JV Split
CommissionEngine::trackClick('AMINA20', 1, 'h2', 'Agent2', 'tiktok_ad1');
$pdo->exec('UPDATE products SET jv_user_id = 3, jv_share_percent = 25 WHERE id = 1');
// Product 1 (60,000) + Bump (15,000) = 75,000 gross.
// AMINA20 (id=5, sponsor_id=4) gets 50% = 37,500; JUMA10 (id=4) gets 5% Tier-2 = 3,750; fee 5% = 3,750; merchant_net = 30,000 -> JV (25%) = 7,500, Primary = 22,500!
$order3 = CommissionEngine::createOrder([
    'product_id' => 1,
    'quantity' => 1,
    'buyer_name' => 'Zainab Bump',
    'buyer_phone' => '0733112233',
    'ref_code' => 'AMINA20',
    'tid' => 'tiktok_ad1',
    'bump_added' => 1,
]);
assertTrue((float)$order3['gross_amount'] === 75000.0, 'Order Bump added 15,000 to gross (75,000)');
assertTrue((int)$order3['tier2_affiliate_id'] === 4 && (float)$order3['tier2_commission'] === 3750.0, 'Tier-2 Override calculated (3,750)');

CommissionEngine::completeOrderAndCreditCommission((int)$order3['id'], 2, 'merchant');
$jumaBal = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 4')->fetchColumn();
$jvBal = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 3')->fetchColumn();
assertTrue($jumaBal === 63750.0, 'Sponsor JUMA10 received Tier-2 override (60,000 + 3,750 = 63,750)');
assertTrue($jvBal === 7500.0, 'JV Partner received 25% split (7,500)');

$aminaAnalytics = CommissionEngine::getAffiliateAnalytics($pdo, 5);
assertTrue(!empty($aminaAnalytics['tid_breakdown']) && $aminaAnalytics['tid_breakdown'][0]['tid'] === 'tiktok_ad1', 'TID breakdown tracked tiktok_ad1');

// 10. Anti-Fraud Click Shield (max 5 clicks/hr per ip_hash + affiliate + product)
for ($i = 0; $i < 7; $i++) {
    CommissionEngine::trackClick('JUMA10', 2, 'spam_ip_hash_1', 'SpamBot');
}
$spamCount = (int)$pdo->query("SELECT COUNT(*) FROM clicks WHERE ip_hash = 'spam_ip_hash_1' AND affiliate_id = 4 AND product_id = 2")->fetchColumn();
assertTrue($spamCount === 5, 'Click Shield rate-limited 7 spam clicks down to 5');

// 11. Self-Referral Phone Blocker + fraud_alerts
$jumaPhone = (string)$pdo->query('SELECT phone FROM users WHERE id = 4')->fetchColumn();
$selfOrder = CommissionEngine::createOrder([
    'product_id' => 2,
    'quantity' => 1,
    'buyer_name' => 'Juma Self',
    'buyer_phone' => $jumaPhone,
    'ref_code' => 'JUMA10',
]);
assertTrue($selfOrder['affiliate_id'] === null && (float)$selfOrder['commission_amount'] === 0.0, 'Self-referral blocked when buyer phone matches affiliate phone');
$alertCount = (int)$pdo->query('SELECT COUNT(*) FROM fraud_alerts WHERE order_id = ' . (int)$selfOrder['id'])->fetchColumn();
assertTrue($alertCount === 1, 'Fraud alert logged for blocked self-referral');

// 12. Top Promoters Leaderboard & Monthly Bonus Pool
$lb = CommissionEngine::getLeaderboard($pdo, 10);
assertTrue($lb['bonus_pool'] === 250000.0 && count($lb['leaders']) >= 2, 'Leaderboard returns bonus pool and ranked promoters');
assertTrue((float)$lb['leaders'][0]['total_earned'] >= (float)$lb['leaders'][1]['total_earned'], 'Leaderboard sorted descending by earned commission');

// 13. Branded Short-Links
$pdo->prepare('INSERT INTO short_links (slug, affiliate_id, product_id, tid, clicks, created_at) VALUES (?, ?, ?, ?, 0, ?)')
    ->execute(['juma-power', 4, 2, 'ig_bio', time()]);
$slRow = $pdo->query("SELECT * FROM short_links WHERE slug = 'juma-power'")->fetch();
assertTrue($slRow && (int)$slRow['affiliate_id'] === 4 && (int)$slRow['product_id'] === 2, 'Branded short-link stored and queryable');

// 14. Instant Payment Gateway + HMAC Signature + Digital Delivery (License Key & Download Token)
$digOrder = CommissionEngine::createOrder([
    'product_id' => 3, // Digital product
    'quantity' => 1,
    'buyer_name' => 'Neema Digital',
    'buyer_phone' => '0744556677',
    'ref_code' => 'JUMA10',
    'payment_method' => 'mpesa',
]);
$gwInit = \App\PaymentGateway::initiateCheckout($digOrder);
assertTrue($gwInit['mode'] === 'instant' && str_starts_with($gwInit['gateway_ref'], 'MPESA-'), 'Instant M-Pesa checkout initiated');
$payload = json_encode(['order_code' => $digOrder['order_code']]);
$sig = hash_hmac('sha256', $payload, 'mdandu_webhook_secret_2026');
assertTrue(\App\PaymentGateway::verifyWebhookSignature($payload, $sig, 'mdandu_webhook_secret_2026'), 'Webhook HMAC signature verified');

$paidOrder = CommissionEngine::markOrderPaidAndComplete((int)$digOrder['id'], $gwInit['gateway_ref'], 'mpesa');
assertTrue($paidOrder['payment_status'] === 'paid' && $paidOrder['status'] === 'completed', 'Payment webhook/confirm completed order');
assertTrue(str_starts_with((string)$paidOrder['license_key'], 'MDB-') && strlen((string)$paidOrder['download_token']) === 32, 'Digital license_key and download_token generated');

// 15. Recurring Subscription Billing & Renewal Commission
$subOrder = CommissionEngine::createOrder([
    'product_id' => 2, // Monthly PosSmart Cloud (45,000, recurring 30% = 13,500)
    'quantity' => 1,
    'buyer_name' => 'Duka Subscription',
    'buyer_phone' => '0766778899',
    'ref_code' => 'AMINA20',
    'payment_method' => 'azampay',
]);
CommissionEngine::markOrderPaidAndComplete((int)$subOrder['id'], 'AZAM-SUB1', 'azampay');
$subRow = $pdo->query('SELECT * FROM subscriptions WHERE order_id = ' . (int)$subOrder['id'])->fetch();
assertTrue($subRow && $subRow['status'] === 'active' && (int)$subRow['cycles_paid'] === 1, 'Subscription created on monthly product completion');

$aminaBeforeRenew = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 5')->fetchColumn();
$renewalOrder = CommissionEngine::renewSubscription((int)$subRow['id']);
$aminaAfterRenew = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 5')->fetchColumn();
assertTrue((float)$renewalOrder['commission_amount'] === 13500.0 && ($aminaAfterRenew - $aminaBeforeRenew) === 13500.0, 'Recurring subscription renewal credited 30% (13,500) to AMINA20');

// 16. WhatsApp / SMS Notification Outbox & Promo Assets Vault
$notifCount = (int)$pdo->query('SELECT COUNT(*) FROM notifications_log')->fetchColumn();
assertTrue($notifCount >= 4, 'WhatsApp/SMS notifications logged automatically');
$assetCount = (int)$pdo->query('SELECT COUNT(*) FROM promo_assets')->fetchColumn();
assertTrue($assetCount >= 3, 'Promo Assets Vault seeded with swipes & videos');

// 17. Multi-Currency + Affiliate Tiers + Merchant API Key
assertTrue(str_starts_with(\App\Currency::format(100000, 'KES'), 'KES '), 'Multi-currency KES formatting works');
assertTrue(str_starts_with(\App\Currency::format(100000, 'USD'), '$ '), 'Multi-currency USD formatting works');
assertTrue(CommissionEngine::getAffiliateTier(600000)['name'] === 'Gold', 'Affiliate Tier Gold resolved accurately');
$merKey = (string)$pdo->query('SELECT api_key FROM users WHERE id = 2')->fetchColumn();
assertTrue(str_starts_with($merKey, 'mdk_'), 'Merchant REST API key seeded');

// 18. Abandoned Cart Recovery
$abandonedOrder = CommissionEngine::createOrder([
    'product_id' => 4,
    'quantity' => 1,
    'buyer_name' => 'Asha Cart',
    'buyer_phone' => '0711998877',
    'payment_method' => 'mpesa',
]);
$abandonedList = CommissionEngine::getAbandonedCarts($pdo, 3);
assertTrue(!empty($abandonedList) && $abandonedList[0]['order_code'] === $abandonedOrder['order_code'], 'Abandoned checkout detected');
CommissionEngine::sendAbandonedCartReminder((int)$abandonedOrder['id']);

// 19. Disputes & Refund Wallet Reversal
$dispId = CommissionEngine::createDispute((int)$paidOrder['id'], '0744556677', 'Bidhaa haikufunguka');
$jumaBeforeRefund = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 4')->fetchColumn();
CommissionEngine::resolveDispute($dispId, 'approved_refund', 'Refunded per buyer request');
$jumaAfterRefund = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = 4')->fetchColumn();
assertTrue($jumaAfterRefund < $jumaBeforeRefund, 'Dispute refund reversed affiliate commission from wallet');

// 20. Auto-Distribute Monthly Bonus Pool (Top 3)
$awarded = CommissionEngine::distributeMonthlyBonusPool();
assertTrue(count($awarded) >= 2 && (float)$awarded[0]['amount'] > 0, 'Monthly Bonus Pool distributed to top promoters');

// 21. Registration, Profile Update, Password Change & Reset
$newUser = \App\Auth::register('Neema Test', 'neema@mdandu.co.tz', '0722334455', 'Secret123!', 'affiliate', 'JUMA10', 'Arusha', 'Tigo Pesa', '0722334455');
assertTrue($newUser['location'] === 'Arusha' && $newUser['payout_method'] === 'Tigo Pesa', 'Registration saved location and payout method');
$updated = \App\Auth::updateProfile((int)$newUser['id'], [
    'name' => 'Neema Pro',
    'phone' => '0722334455',
    'location' => 'Mwanza',
    'bio' => 'Digital marketer',
    'payout_method' => 'M-Pesa',
    'payout_account' => '0755001122',
]);
assertTrue($updated['name'] === 'Neema Pro' && $updated['location'] === 'Mwanza' && $updated['bio'] === 'Digital marketer', 'Profile and account settings updated');
\App\Auth::changePassword((int)$newUser['id'], 'Secret123!', 'NewPass99!');
assertTrue((bool)\App\Auth::login('neema@mdandu.co.tz', 'NewPass99!'), 'Password changed and verified with login');
\App\Auth::resetPasswordByEmailAndPhone('neema@mdandu.co.tz', '0722334455', 'ResetPass77!');
assertTrue((bool)\App\Auth::login('neema@mdandu.co.tz', 'ResetPass77!'), 'Password reset via email and phone succeeded');

// 22. Product Reviews, Watchlist, Support Tickets & Verified Merchants
$verifiedMerchants = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_verified = 1')->fetchColumn();
assertTrue($verifiedMerchants >= 2, 'Default merchants seeded as verified');
$revCount = (int)$pdo->query('SELECT COUNT(*) FROM reviews WHERE product_id = 1')->fetchColumn();
assertTrue($revCount >= 1, 'Product reviews seeded and queryable');
$pdo->prepare('INSERT INTO watchlist (user_id, product_id, created_at) VALUES (?, ?, ?)')->execute([(int)$newUser['id'], 1, time()]);
$wCount = (int)$pdo->query('SELECT COUNT(*) FROM watchlist WHERE user_id = ' . (int)$newUser['id'])->fetchColumn();
assertTrue($wCount === 1, 'Watchlist item saved for user');
$pdo->prepare("INSERT INTO support_tickets (user_id, subject, message, status, created_at, updated_at) VALUES (?, ?, ?, 'open', ?, ?)")
    ->execute([(int)$newUser['id'], 'Msaada wa Payout', 'Naomba uhakiki', time(), time()]);
$tCount = (int)$pdo->query('SELECT COUNT(*) FROM support_tickets WHERE user_id = ' . (int)$newUser['id'])->fetchColumn();
assertTrue($tCount === 1, 'Support ticket created and stored');
$pdo->prepare('INSERT INTO admin_audit_logs (admin_id, action, details, created_at) VALUES (?, ?, ?, ?)')->execute([1, 'test_audit', 'Verified audit table', time()]);
$aCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_audit_logs')->fetchColumn();
assertTrue($aCount === 1, 'Admin audit log recorded and queryable');

// 23. Domain Settings & Pages CMS
$pagesCount = (int)$pdo->query('SELECT COUNT(*) FROM pages WHERE is_published = 1')->fetchColumn();
assertTrue($pagesCount >= 5, 'Default CMS pages (about, how-it-works, terms, privacy, faq) seeded');
$siteName = (string)$pdo->query("SELECT value FROM settings WHERE key = 'site_name'")->fetchColumn();
assertTrue($siteName === 'MdanduBank', 'Site name setting seeded');
assertTrue(\App\Url::full('/admin') === 'http://localhost:8080/admin', 'Url::full resolves domain/admin cleanly');

@unlink($tmpDb);
echo "\nALL 53 TESTS PASSED!\n";
