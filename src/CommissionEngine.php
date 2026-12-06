<?php

namespace App;

use PDO;

class CommissionEngine
{
    public static function getPlatformFeePercent(PDO $pdo): float
    {
        $val = $pdo->query("SELECT value FROM settings WHERE key = 'platform_fee_percent'")->fetchColumn();
        $pct = ($val !== false) ? (float)$val : 5.0;
        return max(0.0, min(30.0, $pct));
    }

    public static function getTier2OverridePercent(PDO $pdo): float
    {
        $val = $pdo->query("SELECT value FROM settings WHERE key = 'tier2_override_percent'")->fetchColumn();
        $pct = ($val !== false) ? (float)$val : 5.0;
        return max(0.0, min(20.0, $pct));
    }

    public static function trackClick(string $refCode, int $productId = 0, string $ipHash = '', string $ua = '', string $tid = ''): ?array
    {
        $code = strtoupper(trim($refCode));
        if ($code === '') {
            return null;
        }
        $cleanTid = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $tid), 0, 40);
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id, name, ref_code FROM users WHERE ref_code = ? AND is_active = 1');
        $stmt->execute([$code]);
        $aff = $stmt->fetch();
        if (!$aff) {
            return null;
        }

        if ($ipHash !== '') {
            $rl = $pdo->prepare('SELECT COUNT(*) FROM clicks WHERE ip_hash = ? AND affiliate_id = ? AND product_id = ? AND created_at >= ?');
            $rl->execute([$ipHash, (int)$aff['id'], $productId, time() - 3600]);
            if ((int)$rl->fetchColumn() >= 5) {
                return $aff;
            }
        }

        $ins = $pdo->prepare('INSERT INTO clicks (affiliate_id, product_id, tid, ip_hash, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute([(int)$aff['id'], $productId, $cleanTid, $ipHash, substr($ua, 0, 200), time()]);

        return $aff;
    }

    private static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        return strlen($digits) >= 9 ? substr($digits, -9) : $digits;
    }

    public static function calculateCommission(array $product, int $quantity, float $gross): float
    {
        $val = (float)$product['commission_value'];
        if ($product['commission_type'] === 'fixed') {
            return min($gross, round(max(0.0, $val * $quantity), 2));
        }
        return round($gross * (max(0.0, min(80.0, $val)) / 100.0), 2);
    }

    public static function createOrder(array $input): array
    {
        $pdo = Database::connect();
        $productId = (int)($input['product_id'] ?? 0);
        $qty = max(1, (int)($input['quantity'] ?? 1));
        $buyerName = trim((string)($input['buyer_name'] ?? ''));
        $buyerPhone = trim((string)($input['buyer_phone'] ?? ''));
        $buyerLocation = trim((string)($input['buyer_location'] ?? ''));
        $refCode = strtoupper(trim((string)($input['ref_code'] ?? '')));
        $tid = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['tid'] ?? '')), 0, 40);
        $wantBump = !empty($input['bump_added']);

        if ($buyerName === '' || $buyerPhone === '') {
            throw new \InvalidArgumentException('Jina na namba ya simu ya mnunuzi vinahitajika.');
        }

        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $pStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
            $pStmt->execute([$productId]);
            $product = $pStmt->fetch();
            if (!$product) {
                throw new \RuntimeException('Bidhaa haikupatikana.');
            }
            if ((int)$product['stock_qty'] < $qty) {
                throw new \RuntimeException('Stock iliyopo haitoshi kwa idadi uliyoomba.');
            }

            $affiliateId = null;
            $tier2AffId = null;
            $selfReferralBlocked = 0;
            if ($refCode !== '') {
                $aStmt = $pdo->prepare('SELECT id, sponsor_id, phone FROM users WHERE ref_code = ? AND is_active = 1');
                $aStmt->execute([$refCode]);
                $affRow = $aStmt->fetch();
                $foundAffId = (int)($affRow['id'] ?? 0);
                if ($foundAffId > 0 && $foundAffId !== (int)$product['merchant_id']) {
                    $normBuyer = self::normalizePhone($buyerPhone);
                    $normAff = self::normalizePhone((string)($affRow['phone'] ?? ''));
                    if ($normBuyer !== '' && $normAff !== '' && $normBuyer === $normAff) {
                        $selfReferralBlocked = $foundAffId;
                    } else {
                        $affiliateId = $foundAffId;
                        $spId = (int)($affRow['sponsor_id'] ?? 0);
                        if ($spId > 0 && $spId !== $affiliateId && $spId !== (int)$product['merchant_id']) {
                            $tier2AffId = $spId;
                        }
                    }
                }
            }

            $unitPrice = round((float)$product['price'], 2);
            $bumpAdded = ($wantBump && (float)($product['bump_price'] ?? 0) > 0 && trim((string)($product['bump_title'] ?? '')) !== '') ? 1 : 0;
            $bumpPrice = $bumpAdded ? round((float)$product['bump_price'], 2) : 0.0;
            $gross = round(($unitPrice * $qty) + $bumpPrice, 2);

            $commission = $affiliateId ? self::calculateCommission($product, $qty, $gross) : 0.0;
            $tier2Pct = $tier2AffId ? self::getTier2OverridePercent($pdo) : 0.0;
            $tier2Comm = $tier2AffId ? round($gross * ($tier2Pct / 100.0), 2) : 0.0;
            $feePct = self::getPlatformFeePercent($pdo);
            $platformFee = round($gross * ($feePct / 100.0), 2);
            $merchantNet = max(0.0, round($gross - $commission - $tier2Comm - $platformFee, 2));

            $orderCode = 'ORD-' . strtoupper(bin2hex(random_bytes(4)));

            $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?')->execute([$qty, $productId]);

            $ins = $pdo->prepare('
                INSERT INTO orders (
                    order_code, product_id, merchant_id, affiliate_id, tier2_affiliate_id, tid, bump_added,
                    buyer_name, buyer_phone, buyer_location, quantity,
                    unit_price, gross_amount, commission_amount, tier2_commission, platform_fee, merchant_net,
                    payment_method, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $paymentMethod = trim((string)($input['payment_method'] ?? 'cod'));
            if (!in_array($paymentMethod, ['cod', 'mpesa', 'tigopesa', 'airtelmoney', 'azampay', 'card'], true)) {
                $paymentMethod = 'cod';
            }
            $ins->execute([
                $orderCode,
                $productId,
                (int)$product['merchant_id'],
                $affiliateId,
                $tier2AffId,
                $tid,
                $bumpAdded,
                $buyerName,
                $buyerPhone,
                $buyerLocation,
                $qty,
                $unitPrice,
                $gross,
                $commission,
                $tier2Comm,
                $platformFee,
                $merchantNet,
                $paymentMethod,
                'pending',
                time(),
            ]);

            $orderId = (int)$pdo->lastInsertId();
            if ($selfReferralBlocked > 0) {
                $ipHash = substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'cli')), 0, 16);
                $pdo->prepare('INSERT INTO fraud_alerts (order_id, affiliate_id, reason, ip_hash, created_at) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$orderId, $selfReferralBlocked, 'Self-referral blocked: buyer phone matches affiliate phone (' . $refCode . ')', $ipHash, time()]);
            }
            $pdo->exec('COMMIT');

            $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
            $oStmt->execute([$orderId]);
            $createdOrder = $oStmt->fetch();
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
        Notifier::notifyOrderCreated($pdo, $createdOrder, (string)$product['title']);
        return $createdOrder;
    }

    public static function completeOrderAndCreditCommission(int $orderId, int $actorUserId, string $actorRole): array
    {
        $pdo = Database::connect();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
            $oStmt->execute([$orderId]);
            $order = $oStmt->fetch();
            if (!$order) {
                throw new \RuntimeException('Oda haikupatikana.');
            }
            if ($actorRole !== 'admin' && (int)$order['merchant_id'] !== $actorUserId) {
                throw new \RuntimeException('Huna ruhusa ya kuthibitisha oda hii.');
            }
            if (!in_array($order['status'], ['pending', 'shipped'], true)) {
                throw new \RuntimeException('Oda hii tayari imeshashughulikiwa (' . $order['status'] . ').');
            }

            $now = time();
            $prodMeta = $pdo->query('SELECT product_type, auto_license_key, digital_file_path, billing_cycle, jv_user_id, jv_share_percent FROM products WHERE id = ' . (int)$order['product_id'])->fetch();
            $licenseKey = (string)($order['license_key'] ?? '');
            $dlToken = (string)($order['download_token'] ?? '');
            if (($prodMeta['product_type'] ?? 'physical') === 'digital') {
                if ($dlToken === '') {
                    $dlToken = bin2hex(random_bytes(16));
                }
                if ($licenseKey === '' && (!empty($prodMeta['auto_license_key']) || empty($prodMeta['digital_file_path']))) {
                    $licenseKey = 'MDB-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
                }
            }

            $pdo->prepare("UPDATE orders SET status = 'completed', payment_status = 'paid', license_key = ?, download_token = ?, completed_at = ? WHERE id = ?")
                ->execute([$licenseKey, $dlToken, $now, $orderId]);
            $pdo->prepare('UPDATE products SET total_sales = total_sales + 1 WHERE id = ?')->execute([(int)$order['product_id']]);

            if (!empty($order['affiliate_id']) && (float)$order['commission_amount'] > 0) {
                $affId = (int)$order['affiliate_id'];
                $comm = round((float)$order['commission_amount'], 2);
                $uStmt = $pdo->prepare('SELECT wallet_balance, total_earned FROM users WHERE id = ?');
                $uStmt->execute([$affId]);
                $aff = $uStmt->fetch();
                if ($aff) {
                    $newBal = round((float)$aff['wallet_balance'] + $comm, 2);
                    $newTot = round((float)$aff['total_earned'] + $comm, 2);
                    $pdo->prepare('UPDATE users SET wallet_balance = ?, total_earned = ? WHERE id = ?')->execute([$newBal, $newTot, $affId]);
                    $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$affId, $orderId, 'commission_credit', $comm, $newBal, 'Kamisheni ya mauzo #' . $order['order_code'], $now]);
                }

                // Recalculate ClickBank-style Gravity Score from distinct affiliates selling this product
                $distinctAffs = (int)$pdo->query("SELECT COUNT(DISTINCT affiliate_id) FROM orders WHERE product_id = " . (int)$order['product_id'] . " AND status = 'completed' AND affiliate_id IS NOT NULL")->fetchColumn();
                $pdo->prepare('UPDATE products SET gravity_score = gravity_score + ? WHERE id = ?')->execute([max(1.0, $distinctAffs * 0.5), (int)$order['product_id']]);
            }

            if (!empty($order['tier2_affiliate_id']) && (float)($order['tier2_commission'] ?? 0) > 0) {
                $t2Id = (int)$order['tier2_affiliate_id'];
                $t2Comm = round((float)$order['tier2_commission'], 2);
                $t2Stmt = $pdo->prepare('SELECT wallet_balance, total_earned FROM users WHERE id = ?');
                $t2Stmt->execute([$t2Id]);
                $t2Row = $t2Stmt->fetch();
                if ($t2Row) {
                    $newT2Bal = round((float)$t2Row['wallet_balance'] + $t2Comm, 2);
                    $newT2Tot = round((float)$t2Row['total_earned'] + $t2Comm, 2);
                    $pdo->prepare('UPDATE users SET wallet_balance = ?, total_earned = ? WHERE id = ?')->execute([$newT2Bal, $newT2Tot, $t2Id]);
                    $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$t2Id, $orderId, 'tier2_override', $t2Comm, $newT2Bal, 'Tier-2 Override #' . $order['order_code'], $now]);
                }
            }

            $merchId = (int)$order['merchant_id'];
            $mNet = round((float)$order['merchant_net'], 2);
            $prodRow = $pdo->query('SELECT jv_user_id, jv_share_percent FROM products WHERE id = ' . (int)$order['product_id'])->fetch();
            $jvUserId = (int)($prodRow['jv_user_id'] ?? 0);
            $jvPct = max(0.0, min(80.0, (float)($prodRow['jv_share_percent'] ?? 0)));
            $jvCredit = ($jvUserId > 0 && $jvUserId !== $merchId && $jvPct > 0 && $mNet > 0)
                ? round($mNet * ($jvPct / 100.0), 2)
                : 0.0;
            $primaryCredit = max(0.0, round($mNet - $jvCredit, 2));

            if ($jvCredit > 0) {
                $jStmt = $pdo->prepare('SELECT wallet_balance, total_earned FROM users WHERE id = ?');
                $jStmt->execute([$jvUserId]);
                $jvRow = $jStmt->fetch();
                if ($jvRow) {
                    $newJBal = round((float)$jvRow['wallet_balance'] + $jvCredit, 2);
                    $newJTot = round((float)$jvRow['total_earned'] + $jvCredit, 2);
                    $pdo->prepare('UPDATE users SET wallet_balance = ?, total_earned = ? WHERE id = ?')->execute([$newJBal, $newJTot, $jvUserId]);
                    $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$jvUserId, $orderId, 'jv_share_credit', $jvCredit, $newJBal, 'JV Split (' . $jvPct . '%) #' . $order['order_code'], $now]);
                } else {
                    $primaryCredit = $mNet;
                }
            }

            if ($primaryCredit > 0) {
                $mStmt = $pdo->prepare('SELECT wallet_balance, total_earned FROM users WHERE id = ?');
                $mStmt->execute([$merchId]);
                $merch = $mStmt->fetch();
                if ($merch) {
                    $newMBal = round((float)$merch['wallet_balance'] + $primaryCredit, 2);
                    $newMTot = round((float)$merch['total_earned'] + $primaryCredit, 2);
                    $pdo->prepare('UPDATE users SET wallet_balance = ?, total_earned = ? WHERE id = ?')->execute([$newMBal, $newMTot, $merchId]);
                    $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$merchId, $orderId, 'merchant_sale_credit', $primaryCredit, $newMBal, 'Mapato halisi ya oda #' . $order['order_code'], $now]);
                }
            }

            if (in_array($prodMeta['billing_cycle'] ?? 'one_time', ['monthly', 'yearly'], true)) {
                $existingSub = (int)$pdo->query('SELECT COUNT(*) FROM subscriptions WHERE order_id = ' . $orderId)->fetchColumn();
                if ($existingSub === 0) {
                    $interval = ($prodMeta['billing_cycle'] === 'yearly') ? 365 * 86400 : 30 * 86400;
                    $pdo->prepare("
                        INSERT INTO subscriptions (
                            order_id, product_id, merchant_id, affiliate_id, tier2_affiliate_id,
                            buyer_name, buyer_phone, amount, billing_cycle, status, next_billing_at, cycles_paid, created_at
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, 1, ?)
                    ")->execute([
                        $orderId,
                        (int)$order['product_id'],
                        $merchId,
                        $order['affiliate_id'],
                        $order['tier2_affiliate_id'],
                        $order['buyer_name'],
                        $order['buyer_phone'],
                        (float)$order['gross_amount'],
                        $prodMeta['billing_cycle'],
                        $now + $interval,
                        $now,
                    ]);
                }
            }

            $pdo->exec('COMMIT');

            $oStmt->execute([$orderId]);
            $completedOrder = $oStmt->fetch();
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
        Notifier::notifyOrderCompleted($pdo, $completedOrder);
        return $completedOrder;
    }

    public static function markOrderPaidAndComplete(int $orderId, string $gatewayRef, string $method = 'azampay'): array
    {
        $pdo = Database::connect();
        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $oStmt->execute([$orderId]);
        $order = $oStmt->fetch();
        if (!$order) {
            throw new \RuntimeException('Oda haikupatikana.');
        }

        $pdo->prepare("UPDATE orders SET payment_status = 'paid', gateway_ref = ?, payment_method = ? WHERE id = ?")
            ->execute([$gatewayRef, $method, $orderId]);

        if (in_array($order['status'], ['pending', 'shipped'], true)) {
            return self::completeOrderAndCreditCommission($orderId, 0, 'admin');
        }
        $oStmt->execute([$orderId]);
        return $oStmt->fetch();
    }

    public static function renewSubscription(int $subscriptionId): array
    {
        $pdo = Database::connect();
        $sStmt = $pdo->prepare('SELECT * FROM subscriptions WHERE id = ?');
        $sStmt->execute([$subscriptionId]);
        $sub = $sStmt->fetch();
        if (!$sub || $sub['status'] !== 'active') {
            throw new \RuntimeException('Subscription haipo au imesitishwa.');
        }

        $pStmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $pStmt->execute([(int)$sub['product_id']]);
        $product = $pStmt->fetch();
        if (!$product) {
            throw new \RuntimeException('Bidhaa ya subscription haikupatikana.');
        }

        $gross = round((float)$sub['amount'], 2);
        $recPct = (float)($product['recurring_percent'] ?? 0);
        $comm = 0.0;
        if (!empty($sub['affiliate_id'])) {
            $comm = $recPct > 0
                ? round($gross * (min(80.0, $recPct) / 100.0), 2)
                : self::calculateCommission($product, 1, $gross);
        }
        $tier2Pct = !empty($sub['tier2_affiliate_id']) ? self::getTier2OverridePercent($pdo) : 0.0;
        $tier2Comm = !empty($sub['tier2_affiliate_id']) ? round($gross * ($tier2Pct / 100.0), 2) : 0.0;
        $feePct = self::getPlatformFeePercent($pdo);
        $platformFee = round($gross * ($feePct / 100.0), 2);
        $merchantNet = max(0.0, round($gross - $comm - $tier2Comm - $platformFee, 2));

        $orderCode = 'REN-' . strtoupper(bin2hex(random_bytes(4)));
        $now = time();
        $ins = $pdo->prepare('
            INSERT INTO orders (
                order_code, product_id, merchant_id, affiliate_id, tier2_affiliate_id, tid, bump_added,
                buyer_name, buyer_phone, buyer_location, quantity,
                unit_price, gross_amount, commission_amount, tier2_commission, platform_fee, merchant_net,
                payment_method, payment_status, gateway_ref, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $orderCode,
            (int)$sub['product_id'],
            (int)$sub['merchant_id'],
            $sub['affiliate_id'],
            $sub['tier2_affiliate_id'],
            'recurring',
            $sub['buyer_name'],
            $sub['buyer_phone'],
            'Subscription Renewal',
            $gross,
            $gross,
            $comm,
            $tier2Comm,
            $platformFee,
            $merchantNet,
            'azampay',
            'paid',
            'SUB-' . $subscriptionId . '-C' . ((int)$sub['cycles_paid'] + 1),
            'pending',
            $now,
        ]);
        $renewalOrderId = (int)$pdo->lastInsertId();
        $completed = self::completeOrderAndCreditCommission($renewalOrderId, 0, 'admin');

        $interval = ($sub['billing_cycle'] === 'yearly') ? 365 * 86400 : 30 * 86400;
        $pdo->prepare('UPDATE subscriptions SET cycles_paid = cycles_paid + 1, next_billing_at = ? WHERE id = ?')
            ->execute([$now + $interval, $subscriptionId]);

        return $completed;
    }

    public static function cancelOrder(int $orderId, int $actorUserId, string $actorRole): void
    {
        $pdo = Database::connect();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
            $oStmt->execute([$orderId]);
            $order = $oStmt->fetch();
            if (!$order) {
                throw new \RuntimeException('Oda haikupatikana.');
            }
            if ($actorRole !== 'admin' && (int)$order['merchant_id'] !== $actorUserId) {
                throw new \RuntimeException('Huna ruhusa ya kughairi oda hii.');
            }
            if (!in_array($order['status'], ['pending', 'shipped'], true)) {
                throw new \RuntimeException('Oda hii haiwezi kughairiwa.');
            }

            $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$orderId]);
            $pdo->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?')->execute([(int)$order['quantity'], (int)$order['product_id']]);
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    public static function requestPayout(int $userId, float $amount, string $method, string $account): int
    {
        $amount = round($amount, 2);
        $account = trim($account);
        if ($amount < 5000) {
            throw new \InvalidArgumentException('Kiwango cha chini cha kutoa pesa ni TZS 5,000.');
        }
        if ($account === '') {
            throw new \InvalidArgumentException('Weka namba ya simu au akaunti ya malipo.');
        }

        $pdo = Database::connect();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $uStmt = $pdo->prepare('SELECT wallet_balance FROM users WHERE id = ?');
            $uStmt->execute([$userId]);
            $bal = (float)$uStmt->fetchColumn();
            if ($bal < $amount) {
                throw new \RuntimeException('Salio lako halitoshi kwa kiasi hiki.');
            }

            $now = time();
            $newBal = round($bal - $amount, 2);
            $pdo->prepare('UPDATE users SET wallet_balance = ? WHERE id = ?')->execute([$newBal, $userId]);

            $pStmt = $pdo->prepare("INSERT INTO payouts (user_id, amount, method, account, status, created_at) VALUES (?, ?, ?, ?, 'pending', ?)");
            $pStmt->execute([$userId, $amount, $method, $account, $now]);
            $payoutId = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, NULL, ?, ?, ?, ?, ?)')
                ->execute([$userId, 'payout_request', -$amount, $newBal, 'Ombi la malipo #' . $payoutId . ' (' . $method . ')', $now]);

            $pdo->exec('COMMIT');
            return $payoutId;
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
    }

    public static function processPayout(int $payoutId, string $action, string $adminNote = ''): void
    {
        if (!in_array($action, ['paid', 'rejected'], true)) {
            throw new \InvalidArgumentException('Hatua si sahihi.');
        }

        $pdo = Database::connect();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $pStmt = $pdo->prepare('SELECT * FROM payouts WHERE id = ?');
            $pStmt->execute([$payoutId]);
            $payout = $pStmt->fetch();
            if (!$payout || $payout['status'] !== 'pending') {
                throw new \RuntimeException('Ombi hili la malipo tayari limeshashughulikiwa.');
            }

            $now = time();
            $pdo->prepare('UPDATE payouts SET status = ?, admin_note = ?, processed_at = ? WHERE id = ?')
                ->execute([$action, trim($adminNote), $now, $payoutId]);

            if ($action === 'rejected') {
                $uid = (int)$payout['user_id'];
                $amt = round((float)$payout['amount'], 2);
                $uStmt = $pdo->prepare('SELECT wallet_balance FROM users WHERE id = ?');
                $uStmt->execute([$uid]);
                $newBal = round((float)$uStmt->fetchColumn() + $amt, 2);
                $pdo->prepare('UPDATE users SET wallet_balance = ? WHERE id = ?')->execute([$newBal, $uid]);
                $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, NULL, ?, ?, ?, ?, ?)')
                    ->execute([$uid, 'payout_refund', $amt, $newBal, 'Rejesho la ombi #' . $payoutId, $now]);
            }

            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }
        Notifier::notifyPayoutProcessed($pdo, (int)$payout['user_id'], (float)$payout['amount'], $action);
    }

    public static function getAffiliateAnalytics(PDO $pdo, int $affiliateId): array
    {
        $clicks = (int)$pdo->query('SELECT COUNT(*) FROM clicks WHERE affiliate_id = ' . $affiliateId)->fetchColumn();
        $completed = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE affiliate_id = $affiliateId AND status = 'completed'")->fetchColumn();
        $earned = (float)$pdo->query("SELECT COALESCE(SUM(commission_amount), 0) FROM orders WHERE affiliate_id = $affiliateId AND status = 'completed'")->fetchColumn();
        $epc = $clicks > 0 ? round($earned / $clicks, 0) : 0;
        $conv = $clicks > 0 ? round(($completed / $clicks) * 100, 2) : 0.0;

        $days = [];
        $max = 1.0;
        for ($i = 6; $i >= 0; $i--) {
            $start = strtotime("today -$i days");
            $end = $start + 86399;
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(commission_amount), 0) FROM orders WHERE affiliate_id = ? AND status = 'completed' AND completed_at BETWEEN ? AND ?");
            $stmt->execute([$affiliateId, $start, $end]);
            $amt = (float)$stmt->fetchColumn();
            if ($amt > $max) {
                $max = $amt;
            }
            $days[] = ['label' => date('D', $start), 'amount' => $amt];
        }
        foreach ($days as &$d) {
            $d['pct'] = $max > 0 ? max(8, (int)round(($d['amount'] / $max) * 100)) : 8;
        }
        unset($d);

        $tidRows = $pdo->query("
            SELECT c.tid,
                   COUNT(*) AS clicks,
                   (SELECT COUNT(*) FROM orders o WHERE o.affiliate_id = $affiliateId AND o.tid = c.tid AND o.status = 'completed') AS sales,
                   (SELECT COALESCE(SUM(o.commission_amount), 0) FROM orders o WHERE o.affiliate_id = $affiliateId AND o.tid = c.tid AND o.status = 'completed') AS earned
            FROM clicks c
            WHERE c.affiliate_id = $affiliateId AND c.tid != ''
            GROUP BY c.tid
            ORDER BY earned DESC, clicks DESC
            LIMIT 10
        ")->fetchAll();

        $subAffs = $pdo->query("SELECT id, name, ref_code, created_at FROM users WHERE sponsor_id = $affiliateId ORDER BY created_at DESC LIMIT 20")->fetchAll();
        $tier2Earned = (float)$pdo->query("SELECT COALESCE(SUM(tier2_commission), 0) FROM orders WHERE tier2_affiliate_id = $affiliateId AND status = 'completed'")->fetchColumn();

        return [
            'clicks' => $clicks,
            'completed' => $completed,
            'earned' => $earned,
            'epc' => $epc,
            'conversion_rate' => $conv,
            'days' => $days,
            'tid_breakdown' => $tidRows,
            'sub_affiliates' => $subAffs,
            'tier2_earned' => $tier2Earned,
        ];
    }

    public static function getLeaderboard(PDO $pdo, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        $poolVal = $pdo->query("SELECT value FROM settings WHERE key = 'monthly_bonus_pool'")->fetchColumn();
        $bonusPool = ($poolVal !== false) ? (float)$poolVal : 250000.0;

        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.ref_code,
                   COUNT(o.id) AS total_sales,
                   COALESCE(SUM(o.commission_amount), 0) AS total_earned,
                   (SELECT COUNT(*) FROM clicks c WHERE c.affiliate_id = u.id) AS total_clicks
            FROM users u
            JOIN orders o ON o.affiliate_id = u.id AND o.status = 'completed'
            WHERE u.is_active = 1
            GROUP BY u.id
            ORDER BY total_earned DESC, total_sales DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $leaders = $stmt->fetchAll();

        return [
            'bonus_pool' => $bonusPool,
            'leaders' => $leaders,
        ];
    }

    public static function getAffiliateTier(float $totalEarned): array
    {
        if ($totalEarned >= 2000000) {
            return ['name' => 'Diamond', 'bg' => '#e0e7ff', 'fg' => '#3730a3'];
        }
        if ($totalEarned >= 500000) {
            return ['name' => 'Gold', 'bg' => '#fef3c7', 'fg' => '#92400e'];
        }
        if ($totalEarned >= 100000) {
            return ['name' => 'Silver', 'bg' => '#e2e8f0', 'fg' => '#334155'];
        }
        return ['name' => 'Bronze', 'bg' => '#ffedd5', 'fg' => '#9a3412'];
    }

    public static function createDispute(int $orderId, string $buyerPhone, string $reason): int
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Eleza sababu ya ombi la refund/dispute.');
        }
        $pdo = Database::connect();
        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $oStmt->execute([$orderId]);
        $order = $oStmt->fetch();
        if (!$order) {
            throw new \RuntimeException('Oda haikupatikana.');
        }
        if (self::normalizePhone($buyerPhone) !== self::normalizePhone((string)$order['buyer_phone'])) {
            throw new \RuntimeException('Namba ya simu hailingani na ya oda hii.');
        }
        $dup = (int)$pdo->query("SELECT COUNT(*) FROM disputes WHERE order_id = {$orderId} AND status = 'open'")->fetchColumn();
        if ($dup > 0) {
            throw new \RuntimeException('Tayari kuna dispute iliyo wazi kwa oda hii.');
        }
        $ins = $pdo->prepare("INSERT INTO disputes (order_id, buyer_phone, reason, status, created_at) VALUES (?, ?, ?, 'open', ?)");
        $ins->execute([$orderId, trim($buyerPhone), $reason, time()]);
        return (int)$pdo->lastInsertId();
    }

    public static function resolveDispute(int $disputeId, string $action, string $adminNote = ''): void
    {
        if (!in_array($action, ['approved_refund', 'rejected'], true)) {
            throw new \InvalidArgumentException('Hatua ya dispute si sahihi.');
        }
        $pdo = Database::connect();
        $pdo->exec('BEGIN IMMEDIATE');
        $buyerPhone = '';
        $orderCode = '';
        try {
            $dStmt = $pdo->prepare('SELECT * FROM disputes WHERE id = ?');
            $dStmt->execute([$disputeId]);
            $dispute = $dStmt->fetch();
            if (!$dispute || $dispute['status'] !== 'open') {
                throw new \RuntimeException('Dispute haipo au imeshashughulikiwa.');
            }
            $orderId = (int)$dispute['order_id'];
            $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
            $oStmt->execute([$orderId]);
            $order = $oStmt->fetch();
            $buyerPhone = (string)($order['buyer_phone'] ?? $dispute['buyer_phone']);
            $orderCode = (string)($order['order_code'] ?? '');
            $now = time();

            $pdo->prepare('UPDATE disputes SET status = ?, admin_note = ?, resolved_at = ? WHERE id = ?')
                ->execute([$action, trim($adminNote), $now, $disputeId]);

            if ($action === 'approved_refund' && $order && $order['status'] !== 'cancelled') {
                $wasCompleted = ($order['status'] === 'completed');
                $pdo->prepare("UPDATE orders SET status = 'cancelled', payment_status = 'failed' WHERE id = ?")->execute([$orderId]);
                $pdo->prepare('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?')->execute([(int)$order['quantity'], (int)$order['product_id']]);

                if ($wasCompleted) {
                    $ledgerStmt = $pdo->prepare("SELECT user_id, amount FROM wallet_ledger WHERE order_id = ? AND tx_type IN ('commission_credit','tier2_override','jv_share_credit','merchant_sale_credit')");
                    $ledgerStmt->execute([$orderId]);
                    foreach ($ledgerStmt->fetchAll() as $entry) {
                        $uid = (int)$entry['user_id'];
                        $rev = round((float)$entry['amount'], 2);
                        if ($rev <= 0) {
                            continue;
                        }
                        $uBal = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = ' . $uid)->fetchColumn();
                        $newBal = round($uBal - $rev, 2);
                        $pdo->prepare('UPDATE users SET wallet_balance = ? WHERE id = ?')->execute([$newBal, $uid]);
                        $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                            ->execute([$uid, $orderId, 'refund_reversal', -$rev, $newBal, 'Refund reversal #' . $orderCode, $now]);
                    }
                }
            }
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }

        if ($buyerPhone !== '') {
            $msg = $action === 'approved_refund'
                ? "Ombi lako la refund kwa oda #{$orderCode} limekubaliwa."
                : "Ombi lako la refund kwa oda #{$orderCode} limekataliwa: {$adminNote}";
            Notifier::send($pdo, 'whatsapp', $buyerPhone, 'Taarifa ya Dispute', $msg);
        }
    }

    public static function distributeMonthlyBonusPool(): array
    {
        $pdo = Database::connect();
        $lb = self::getLeaderboard($pdo, 3);
        $pool = (float)$lb['bonus_pool'];
        $leaders = $lb['leaders'];
        if ($pool <= 0 || empty($leaders)) {
            throw new \RuntimeException('Hakuna Bonus Pool au washindi wa kuwapa bonus.');
        }

        $splits = count($leaders) === 1 ? [1.0] : (count($leaders) === 2 ? [0.6, 0.4] : [0.5, 0.3, 0.2]);
        $now = time();
        $awarded = [];

        $pdo->exec('BEGIN IMMEDIATE');
        try {
            foreach ($leaders as $i => $leader) {
                $share = round($pool * ($splits[$i] ?? 0), 2);
                if ($share <= 0) {
                    continue;
                }
                $uid = (int)$leader['id'];
                $uRow = $pdo->query('SELECT wallet_balance, total_earned, phone FROM users WHERE id = ' . $uid)->fetch();
                $newBal = round((float)$uRow['wallet_balance'] + $share, 2);
                $newTot = round((float)$uRow['total_earned'] + $share, 2);
                $pdo->prepare('UPDATE users SET wallet_balance = ?, total_earned = ? WHERE id = ?')->execute([$newBal, $newTot, $uid]);
                $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, NULL, ?, ?, ?, ?, ?)')
                    ->execute([$uid, 'bonus_pool_payout', $share, $newBal, 'Monthly Bonus Pool Rank #' . ($i + 1), $now]);
                $awarded[] = ['name' => $leader['name'], 'phone' => (string)($uRow['phone'] ?? ''), 'rank' => $i + 1, 'amount' => $share];
            }
            $pdo->exec('COMMIT');
        } catch (\Throwable $e) {
            $pdo->exec('ROLLBACK');
            throw $e;
        }

        foreach ($awarded as $aw) {
            if ($aw['phone'] !== '') {
                Notifier::send($pdo, 'whatsapp', $aw['phone'], 'Monthly Bonus Pool!', "Hongera #{$aw['rank']}! Umepata bonus ya TZS " . number_format($aw['amount']) . " kwenye wallet yako.");
            }
        }
        return $awarded;
    }

    public static function getAbandonedCarts(PDO $pdo, int $merchantId = 0): array
    {
        $sql = "SELECT o.*, p.title AS product_title FROM orders o JOIN products p ON p.id = o.product_id WHERE o.status = 'pending' AND o.payment_status = 'unpaid' AND o.payment_method != 'cod'";
        if ($merchantId > 0) {
            $sql .= ' AND o.merchant_id = ' . $merchantId;
        }
        $sql .= ' ORDER BY o.created_at DESC LIMIT 25';
        return $pdo->query($sql)->fetchAll();
    }

    public static function sendAbandonedCartReminder(int $orderId): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT o.*, p.title AS product_title FROM orders o JOIN products p ON p.id = o.product_id WHERE o.id = ?');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new \RuntimeException('Oda haikupatikana.');
        }
        $msg = "Habari {$order['buyer_name']}, bado hujakamilisha malipo ya '{$order['product_title']}' (Oda #{$order['order_code']}). Kamilisha sasa kupitia /pay/checkout?code={$order['order_code']}";
        Notifier::send($pdo, 'whatsapp', (string)$order['buyer_phone'], 'Kamilisha Malipo Yako', $msg);
    }
}
