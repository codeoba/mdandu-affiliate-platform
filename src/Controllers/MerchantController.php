<?php

namespace App\Controllers;

use App\Auth;
use App\CommissionEngine;
use App\Database;
use App\View;

class MerchantController
{
    private function requireMerchant(): array
    {
        $user = Auth::user();
        if (!$user || !in_array($user['role'], ['merchant', 'admin'], true)) {
            View::redirect('/login', null, 'Ingia kama Mfanyabiashara (Merchant) kuona ukurasa huu.');
        }
        return $user;
    }

    public function dashboard(): void
    {
        $user = $this->requireMerchant();
        $pdo = Database::connect();

        $pStmt = $pdo->prepare('SELECT * FROM products WHERE merchant_id = ? ORDER BY created_at DESC');
        $pStmt->execute([(int)$user['id']]);
        $products = $pStmt->fetchAll();

        $oStmt = $pdo->prepare('
            SELECT o.*, p.title AS product_title, u.name AS affiliate_name
            FROM orders o
            JOIN products p ON p.id = o.product_id
            LEFT JOIN users u ON u.id = o.affiliate_id
            WHERE o.merchant_id = ?
            ORDER BY o.created_at DESC LIMIT 40
        ');
        $oStmt->execute([(int)$user['id']]);
        $orders = $oStmt->fetchAll();

        $payoutStmt = $pdo->prepare('SELECT * FROM payouts WHERE user_id = ? ORDER BY created_at DESC LIMIT 15');
        $payoutStmt->execute([(int)$user['id']]);
        $payouts = $payoutStmt->fetchAll();

        $paStmt = $pdo->prepare('SELECT pa.*, p.title AS product_title FROM promo_assets pa JOIN products p ON p.id = pa.product_id WHERE pa.merchant_id = ? ORDER BY pa.created_at DESC LIMIT 30');
        $paStmt->execute([(int)$user['id']]);
        $promoAssets = $paStmt->fetchAll();

        $subStmt = $pdo->prepare('SELECT s.*, p.title AS product_title FROM subscriptions s JOIN products p ON p.id = s.product_id WHERE s.merchant_id = ? ORDER BY s.created_at DESC LIMIT 30');
        $subStmt->execute([(int)$user['id']]);
        $subscriptions = $subStmt->fetchAll();

        if (empty($user['api_key'])) {
            $newKey = 'mdk_' . strtolower(bin2hex(random_bytes(8)));
            $pdo->prepare('UPDATE users SET api_key = ? WHERE id = ?')->execute([$newKey, (int)$user['id']]);
            $user['api_key'] = $newKey;
        }
        $abandonedCarts = CommissionEngine::getAbandonedCarts($pdo, (int)$user['id']);

        View::render('merchant', [
            'title' => 'Dashibodi ya Mfanyabiashara',
            'user' => $user,
            'products' => $products,
            'orders' => $orders,
            'payouts' => $payouts,
            'promoAssets' => $promoAssets,
            'subscriptions' => $subscriptions,
            'abandonedCarts' => $abandonedCarts,
        ]);
    }

    public function createProduct(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $cat = trim((string)($_POST['category'] ?? 'Bidhaa')) ?: 'Bidhaa';
        $desc = trim((string)($_POST['description'] ?? ''));
        $price = round((float)($_POST['price'] ?? 0), 2);
        $commType = ($_POST['commission_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $commVal = round((float)($_POST['commission_value'] ?? 10), 2);
        $recPct = max(0.0, min(80.0, round((float)($_POST['recurring_percent'] ?? 0), 2)));
        $rawCycle = (string)($_POST['billing_cycle'] ?? 'one_time');
        $billingCycle = in_array($rawCycle, ['one_time', 'monthly', 'yearly'], true) ? $rawCycle : 'one_time';
        $productType = ($_POST['product_type'] ?? 'physical') === 'digital' ? 'digital' : 'physical';
        $autoLicense = !empty($_POST['auto_license_key']) ? 1 : 0;
        $salesPageUrl = trim((string)($_POST['sales_page_url'] ?? ''));
        $affTools = trim((string)($_POST['affiliate_tools'] ?? ''));
        $bumpTitle = trim((string)($_POST['bump_title'] ?? ''));
        $bumpPrice = max(0.0, round((float)($_POST['bump_price'] ?? 0), 2));
        $jvEmail = strtolower(trim((string)($_POST['jv_email'] ?? '')));
        $jvShare = max(0.0, min(80.0, round((float)($_POST['jv_share_percent'] ?? 0), 2)));
        $stock = max(0, (int)($_POST['stock_qty'] ?? 10));
        $imgUrl = trim((string)($_POST['image_url'] ?? ''));
        $digitalFilePath = '';

        if ($title === '' || $price <= 0 || $commVal <= 0) {
            View::redirect('/merchant', null, 'Jaza jina la bidhaa, bei, na kamisheni sahihi.');
        }

        if (!empty($_FILES['product_image']['tmp_name']) && (int)$_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string)$_FILES['product_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && (int)$_FILES['product_image']['size'] <= 3 * 1024 * 1024) {
                $upDir = __DIR__ . '/../../public/uploads/products';
                if (!is_dir($upDir)) {
                    mkdir($upDir, 0775, true);
                }
                $fname = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upDir . '/' . $fname)) {
                    $imgUrl = '/uploads/products/' . $fname;
                }
            }
        }

        if ($productType === 'digital' && !empty($_FILES['digital_file']['tmp_name']) && (int)$_FILES['digital_file']['error'] === UPLOAD_ERR_OK) {
            $dExt = strtolower(pathinfo((string)$_FILES['digital_file']['name'], PATHINFO_EXTENSION));
            if (in_array($dExt, ['pdf', 'zip', 'mp4', 'mp3', 'txt', 'epub'], true) && (int)$_FILES['digital_file']['size'] <= 25 * 1024 * 1024) {
                $digDir = __DIR__ . '/../../storage/digital_products';
                if (!is_dir($digDir)) {
                    mkdir($digDir, 0775, true);
                }
                $dName = 'dig_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $dExt;
                if (move_uploaded_file($_FILES['digital_file']['tmp_name'], $digDir . '/' . $dName)) {
                    $digitalFilePath = $dName;
                }
            }
        }

        $pdo = Database::connect();
        $jvUserId = null;
        if ($jvEmail !== '' && $jvShare > 0) {
            $jStmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $jStmt->execute([$jvEmail]);
            $foundJv = (int)$jStmt->fetchColumn();
            if ($foundJv > 0 && $foundJv !== (int)$user['id']) {
                $jvUserId = $foundJv;
            }
        }

        $stmt = $pdo->prepare('INSERT INTO products (merchant_id, title, category, description, price, commission_type, commission_value, recurring_percent, billing_cycle, product_type, digital_file_path, auto_license_key, sales_page_url, affiliate_tools, bump_title, bump_price, jv_user_id, jv_share_percent, stock_qty, image_url, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([(int)$user['id'], $title, $cat, $desc, $price, $commType, $commVal, $recPct, $billingCycle, $productType, $digitalFilePath, $autoLicense, $salesPageUrl, $affTools, $bumpTitle, $bumpPrice, $jvUserId, $jvShare, $stock, $imgUrl, time()]);

        View::redirect('/merchant', 'Bidhaa mpya imeongezwa! Ma-Affiliate wanaweza kuanza kuitangaza sasa.');
    }

    public function completeOrder(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }

        $orderId = (int)($_POST['order_id'] ?? 0);
        try {
            CommissionEngine::completeOrderAndCreditCommission($orderId, (int)$user['id'], $user['role']);
            View::redirect('/merchant', 'Oda imekamilika! Kamisheni ya Affiliate na mapato yako vimeingizwa kwenye Wallet.');
        } catch (\Throwable $e) {
            View::redirect('/merchant', null, $e->getMessage());
        }
    }

    public function cancelOrder(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }

        $orderId = (int)($_POST['order_id'] ?? 0);
        try {
            CommissionEngine::cancelOrder($orderId, (int)$user['id'], $user['role']);
            View::redirect('/merchant', 'Oda imeghairiwa na stock imerejeshwa.');
        } catch (\Throwable $e) {
            View::redirect('/merchant', null, $e->getMessage());
        }
    }

    public function requestPayout(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }

        try {
            CommissionEngine::requestPayout(
                (int)$user['id'],
                (float)($_POST['amount'] ?? 0),
                (string)($_POST['method'] ?? 'M-Pesa'),
                (string)($_POST['account'] ?? '')
            );
            View::redirect('/merchant', 'Ombi la kutoa pesa limewasilishwa!');
        } catch (\Throwable $e) {
            View::redirect('/merchant', null, $e->getMessage());
        }
    }

    public function createPromoAsset(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }
        $productId = (int)($_POST['product_id'] ?? 0);
        $type = in_array($_POST['asset_type'] ?? '', ['swipe', 'banner', 'video'], true) ? $_POST['asset_type'] : 'swipe';
        $title = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));

        if ($productId <= 0 || $title === '' || $content === '') {
            View::redirect('/merchant', null, 'Jaza taarifa zote za Promo Asset.');
        }

        $pdo = Database::connect();
        $chk = $pdo->prepare('SELECT id FROM products WHERE id = ? AND merchant_id = ?');
        $chk->execute([$productId, (int)$user['id']]);
        if (!$chk->fetchColumn() && $user['role'] !== 'admin') {
            View::redirect('/merchant', null, 'Bidhaa hii si yako.');
        }

        $pdo->prepare('INSERT INTO promo_assets (product_id, merchant_id, asset_type, title, content, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$productId, (int)$user['id'], $type, $title, $content, time()]);
        View::redirect('/merchant', 'Promo Asset imeongezwa kwenye Affiliate Vault!');
    }

    public function renewSubscription(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }
        $subId = (int)($_POST['subscription_id'] ?? 0);
        try {
            $order = CommissionEngine::renewSubscription($subId);
            View::redirect('/merchant', 'Subscription imeongezwa muda! Oda #' . $order['order_code'] . ' imekamilika na kamisheni kugawanywa.');
        } catch (\Throwable $e) {
            View::redirect('/merchant', null, $e->getMessage());
        }
    }

    public function remindAbandonedCart(): void
    {
        $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }
        try {
            CommissionEngine::sendAbandonedCartReminder((int)($_POST['order_id'] ?? 0));
            View::redirect('/merchant', 'Ukumbusho wa malipo (WhatsApp/SMS) umetumwa kwa mteja!');
        } catch (\Throwable $e) {
            View::redirect('/merchant', null, $e->getMessage());
        }
    }

    public function toggleProduct(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }
        $pid = (int)($_POST['product_id'] ?? 0);
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT is_active FROM products WHERE id = ? AND merchant_id = ?');
        $stmt->execute([$pid, (int)$user['id']]);
        $cur = $stmt->fetchColumn();
        if ($cur === false) {
            View::redirect('/merchant', null, 'Bidhaa haikupatikana.');
        }
        $next = ((int)$cur === 1) ? 0 : 1;
        $pdo->prepare('UPDATE products SET is_active = ? WHERE id = ?')->execute([$next, $pid]);
        View::redirect('/merchant', $next === 1 ? 'Bidhaa imewashwa sokoni.' : 'Bidhaa imesitishwa kwa muda.');
    }

    public function editProductForm(): void
    {
        $user = $this->requireMerchant();
        $pid = (int)($_GET['id'] ?? 0);
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND merchant_id = ?');
        $stmt->execute([$pid, (int)$user['id']]);
        $product = $stmt->fetch();
        if (!$product) {
            View::redirect('/merchant', null, 'Bidhaa haikupatikana.');
        }
        View::render('merchant_edit_product', [
            'title' => 'Hariri Bidhaa — ' . $product['title'],
            'product' => $product,
        ]);
    }

    public function updateProduct(): void
    {
        $user = $this->requireMerchant();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/merchant', null, 'Token ya usalama si sahihi.');
        }
        $pid = (int)($_POST['product_id'] ?? 0);
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND merchant_id = ?');
        $stmt->execute([$pid, (int)$user['id']]);
        $existing = $stmt->fetch();
        if (!$existing) {
            View::redirect('/merchant', null, 'Bidhaa haikupatikana.');
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $cat = trim((string)($_POST['category'] ?? 'Bidhaa')) ?: 'Bidhaa';
        $desc = trim((string)($_POST['description'] ?? ''));
        $price = round((float)($_POST['price'] ?? 0), 2);
        $commType = ($_POST['commission_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $commVal = round((float)($_POST['commission_value'] ?? 10), 2);
        $recPct = max(0.0, min(80.0, round((float)($_POST['recurring_percent'] ?? 0), 2)));
        $rawCycle = (string)($_POST['billing_cycle'] ?? 'one_time');
        $billingCycle = in_array($rawCycle, ['one_time', 'monthly', 'yearly'], true) ? $rawCycle : 'one_time';
        $productType = ($_POST['product_type'] ?? 'physical') === 'digital' ? 'digital' : 'physical';
        $autoLicense = !empty($_POST['auto_license_key']) ? 1 : 0;
        $affTools = trim((string)($_POST['affiliate_tools'] ?? ''));
        $bumpTitle = trim((string)($_POST['bump_title'] ?? ''));
        $bumpPrice = max(0.0, round((float)($_POST['bump_price'] ?? 0), 2));
        $stock = max(0, (int)($_POST['stock_qty'] ?? 0));
        $imgUrl = (string)($existing['image_url'] ?? '');
        $digitalFilePath = (string)($existing['digital_file_path'] ?? '');

        if ($title === '' || $price <= 0 || $commVal <= 0) {
            View::redirect('/merchant/product/edit?id=' . $pid, null, 'Jaza jina la bidhaa, bei, na kamisheni sahihi.');
        }

        if (!empty($_FILES['product_image']['tmp_name']) && (int)$_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string)$_FILES['product_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && (int)$_FILES['product_image']['size'] <= 3 * 1024 * 1024) {
                $upDir = __DIR__ . '/../../public/uploads/products';
                if (!is_dir($upDir)) {
                    mkdir($upDir, 0775, true);
                }
                $fname = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upDir . '/' . $fname)) {
                    $imgUrl = '/uploads/products/' . $fname;
                }
            }
        }

        if ($productType === 'digital' && !empty($_FILES['digital_file']['tmp_name']) && (int)$_FILES['digital_file']['error'] === UPLOAD_ERR_OK) {
            $dExt = strtolower(pathinfo((string)$_FILES['digital_file']['name'], PATHINFO_EXTENSION));
            if (in_array($dExt, ['pdf', 'zip', 'mp4', 'mp3', 'txt', 'epub'], true) && (int)$_FILES['digital_file']['size'] <= 25 * 1024 * 1024) {
                $digDir = __DIR__ . '/../../storage/digital_products';
                if (!is_dir($digDir)) {
                    mkdir($digDir, 0775, true);
                }
                $dName = 'dig_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $dExt;
                if (move_uploaded_file($_FILES['digital_file']['tmp_name'], $digDir . '/' . $dName)) {
                    $digitalFilePath = $dName;
                }
            }
        }

        $upd = $pdo->prepare('UPDATE products SET title=?, category=?, description=?, price=?, commission_type=?, commission_value=?, recurring_percent=?, billing_cycle=?, product_type=?, digital_file_path=?, auto_license_key=?, affiliate_tools=?, bump_title=?, bump_price=?, stock_qty=?, image_url=? WHERE id=? AND merchant_id=?');
        $upd->execute([$title, $cat, $desc, $price, $commType, $commVal, $recPct, $billingCycle, $productType, $digitalFilePath, $autoLicense, $affTools, $bumpTitle, $bumpPrice, $stock, $imgUrl, $pid, (int)$user['id']]);
        View::redirect('/merchant', 'Bidhaa "' . $title . '" imesasishwa kikamilifu!');
    }
}
