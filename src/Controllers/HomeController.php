<?php

namespace App\Controllers;

use App\Auth;
use App\CommissionEngine;
use App\Currency;
use App\Database;
use App\PaymentGateway;
use App\View;

class HomeController
{
    public function index(): void
    {
        $pdo = Database::connect();
        $q = trim((string)($_GET['q'] ?? ''));
        $cat = trim((string)($_GET['cat'] ?? ''));
        $sort = trim((string)($_GET['sort'] ?? 'gravity'));
        $ref = trim((string)($_GET['ref'] ?? ''));

        if ($ref !== '') {
            $aff = CommissionEngine::trackClick($ref, 0, hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
            if ($aff) {
                setcookie('md_aff_ref', $aff['ref_code'], time() + 60 * 86400, '/');
            }
        }

        $sql = 'SELECT p.*, u.name AS merchant_name, u.is_verified AS merchant_verified,
                       (SELECT COALESCE(AVG(r.rating), 0) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
                       (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
                FROM products p JOIN users u ON u.id = p.merchant_id WHERE p.is_active = 1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (p.title LIKE ? OR p.description LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if ($cat !== '') {
            $sql .= ' AND p.category = ?';
            $params[] = $cat;
        }
        if ($sort === 'recurring') {
            $sql .= " AND p.billing_cycle = 'monthly'";
        }
        $orderBy = match ($sort) {
            'commission' => 'p.commission_value DESC, p.gravity_score DESC',
            'newest' => 'p.created_at DESC',
            default => 'p.gravity_score DESC, p.total_sales DESC',
        };
        $sql .= ' ORDER BY ' . $orderBy;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        $categories = $pdo->query('SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category ASC')->fetchAll(\PDO::FETCH_COLUMN);
        $networkStats = [
            'offers' => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
            'affiliates' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'affiliate'")->fetchColumn(),
            'top_gravity' => (float)$pdo->query('SELECT COALESCE(MAX(gravity_score), 0) FROM products WHERE is_active = 1')->fetchColumn(),
        ];

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8080');

        View::render('home', [
            'title' => 'MdanduBank — ClickBank-Style Affiliate Marketplace',
            'products' => $products,
            'categories' => $categories,
            'q' => $q,
            'cat' => $cat,
            'sort' => $sort,
            'networkStats' => $networkStats,
            'baseUrl' => $baseUrl,
            'activeRef' => $_COOKIE['md_aff_ref'] ?? $ref,
        ]);
    }

    public function hop(): void
    {
        $affCode = trim((string)($_GET['aff'] ?? ''));
        $pid = (int)($_GET['pid'] ?? 0);
        $tid = trim((string)($_GET['tid'] ?? ''));
        if ($affCode !== '') {
            $aff = CommissionEngine::trackClick($affCode, $pid, hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), (string)($_SERVER['HTTP_USER_AGENT'] ?? ''), $tid);
            if ($aff) {
                setcookie('md_aff_ref', $aff['ref_code'], time() + 60 * 86400, '/');
                if ($tid !== '') {
                    setcookie('md_aff_tid', substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $tid), 0, 40), time() + 60 * 86400, '/');
                }
            }
        }
        if ($pid > 0) {
            $url = '/product?id=' . $pid . ($affCode !== '' ? '&ref=' . urlencode(strtoupper($affCode)) : '') . ($tid !== '' ? '&tid=' . urlencode($tid) : '');
            header('Location: ' . $url);
            exit;
        }
        header('Location: /' . ($affCode !== '' ? '?ref=' . urlencode(strtoupper($affCode)) : ''));
        exit;
    }

    public function product(int $id): void
    {
        $pdo = Database::connect();
        $ref = trim((string)($_GET['ref'] ?? ''));
        if ($ref !== '') {
            $aff = CommissionEngine::trackClick($ref, $id, hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
            if ($aff) {
                setcookie('md_aff_ref', $aff['ref_code'], time() + 30 * 86400, '/');
            }
        }

        $stmt = $pdo->prepare('SELECT p.*, u.name AS merchant_name, u.phone AS merchant_phone, u.is_verified AS merchant_verified FROM products p JOIN users u ON u.id = p.merchant_id WHERE p.id = ? AND p.is_active = 1');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) {
            http_response_code(404);
            View::render('error', ['title' => '404', 'message' => 'Bidhaa haikupatikana.']);
            return;
        }

        $rStmt = $pdo->prepare('SELECT * FROM reviews WHERE product_id = ? ORDER BY created_at DESC LIMIT 30');
        $rStmt->execute([$id]);
        $reviews = $rStmt->fetchAll();

        $isWatchlisted = false;
        $curUser = Auth::user();
        if ($curUser) {
            $wChk = $pdo->prepare('SELECT COUNT(*) FROM watchlist WHERE user_id = ? AND product_id = ?');
            $wChk->execute([(int)$curUser['id'], $id]);
            $isWatchlisted = ((int)$wChk->fetchColumn() > 0);
        }

        View::render('product', [
            'title' => $product['title'],
            'product' => $product,
            'reviews' => $reviews,
            'isWatchlisted' => $isWatchlisted,
            'activeRef' => $ref !== '' ? strtoupper($ref) : ($_COOKIE['md_aff_ref'] ?? ''),
        ]);
    }

    public function addReview(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/', null, 'Token ya usalama si sahihi.');
        }
        $pid = (int)($_POST['product_id'] ?? 0);
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $comment = trim((string)($_POST['comment'] ?? ''));
        $curUser = Auth::user();
        $name = $curUser ? (string)$curUser['name'] : trim((string)($_POST['reviewer_name'] ?? ''));

        if ($pid <= 0 || $name === '' || $comment === '') {
            View::redirect('/product?id=' . $pid, null, 'Jaza jina lako na maoni ya bidhaa.');
        }

        $pdo = Database::connect();
        $pdo->prepare('INSERT INTO reviews (product_id, user_id, reviewer_name, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$pid, $curUser ? (int)$curUser['id'] : null, $name, $rating, $comment, time()]);
        View::redirect('/product?id=' . $pid, 'Asante! Maoni na nyota zako zimehifadhiwa.');
    }

    public function placeOrder(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/', null, 'Ombi halina token halali ya usalama.');
        }

        $productId = (int)($_POST['product_id'] ?? 0);
        $ref = trim((string)($_POST['ref_code'] ?? ($_COOKIE['md_aff_ref'] ?? '')));
        $tid = trim((string)($_POST['tid'] ?? ($_COOKIE['md_aff_tid'] ?? '')));

        try {
            $order = CommissionEngine::createOrder([
                'product_id' => $productId,
                'quantity' => (int)($_POST['quantity'] ?? 1),
                'buyer_name' => (string)($_POST['buyer_name'] ?? ''),
                'buyer_phone' => (string)($_POST['buyer_phone'] ?? ''),
                'buyer_location' => (string)($_POST['buyer_location'] ?? ''),
                'ref_code' => $ref,
                'tid' => $tid,
                'bump_added' => !empty($_POST['bump_added']),
                'payment_method' => (string)($_POST['payment_method'] ?? 'cod'),
            ]);
            $checkout = PaymentGateway::initiateCheckout($order);
            if ($checkout['mode'] === 'instant') {
                View::redirect($checkout['redirect_url'], 'Oda #' . $order['order_code'] . ' imeundwa! Kamilisha malipo ya ' . strtoupper((string)$order['payment_method']) . ' hapa chini.');
            }
            View::redirect($checkout['redirect_url'], 'Oda yako #' . $order['order_code'] . ' imepokelewa! Muuzaji atawasiliana nawe hivi punde.');
        } catch (\Throwable $e) {
            View::redirect('/product?id=' . $productId, null, $e->getMessage());
        }
    }

    public function payCheckout(): void
    {
        $code = trim((string)($_GET['code'] ?? ''));
        $ref = trim((string)($_GET['ref'] ?? ''));
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT o.*, p.title AS product_title FROM orders o JOIN products p ON p.id = o.product_id WHERE o.order_code = ?');
        $stmt->execute([$code]);
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            View::render('error', ['title' => '404', 'message' => 'Oda haikupatikana.']);
            return;
        }
        View::render('checkout', [
            'title' => 'Malipo ya Papo Hapo — #' . $order['order_code'],
            'order' => $order,
            'gatewayRef' => $ref ?: ('GW-' . strtoupper(bin2hex(random_bytes(3)))),
        ]);
    }

    public function payConfirm(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/', null, 'Token ya usalama si sahihi.');
        }
        $code = trim((string)($_POST['order_code'] ?? ''));
        $gwRef = trim((string)($_POST['gateway_ref'] ?? ('SANDBOX-' . strtoupper(bin2hex(random_bytes(3))))));
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id, payment_method FROM orders WHERE order_code = ?');
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if (!$row) {
            View::redirect('/', null, 'Oda haikupatikana.');
        }
        try {
            CommissionEngine::markOrderPaidAndComplete((int)$row['id'], $gwRef, (string)$row['payment_method']);
            View::redirect('/order/receipt?code=' . urlencode($code), 'Malipo yamethibitishwa! Bidhaa na risiti yako viko tayari.');
        } catch (\Throwable $e) {
            View::redirect('/order/receipt?code=' . urlencode($code), null, $e->getMessage());
        }
    }

    public function orderReceipt(): void
    {
        $code = trim((string)($_GET['code'] ?? ''));
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT o.*, p.title AS product_title, p.product_type, p.billing_cycle FROM orders o JOIN products p ON p.id = o.product_id WHERE o.order_code = ?');
        $stmt->execute([$code]);
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            View::render('error', ['title' => '404', 'message' => 'Risiti haikupatikana.']);
            return;
        }
        View::render('receipt', [
            'title' => 'Risiti ya Oda #' . $order['order_code'],
            'order' => $order,
        ]);
    }

    public function downloadDigital(string $token): void
    {
        $clean = preg_replace('/[^a-f0-9]/i', '', $token);
        $pdo = Database::connect();
        $stmt = $pdo->prepare("SELECT o.*, p.title AS product_title, p.digital_file_path FROM orders o JOIN products p ON p.id = o.product_id WHERE o.download_token = ? AND o.status = 'completed'");
        $stmt->execute([$clean]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            View::render('error', ['title' => '404', 'message' => 'Faili halipatikani au malipo hayajakamilika.']);
            return;
        }

        if (!empty($row['digital_file_path'])) {
            $full = __DIR__ . '/../../storage/digital_products/' . basename((string)$row['digital_file_path']);
            if (is_file($full)) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($full) . '"');
                header('Content-Length: ' . filesize($full));
                readfile($full);
                exit;
            }
        }

        $cert = "MDANDUBANK DIGITAL DELIVERY CERTIFICATE\n"
            . "=======================================\n"
            . "Order Code  : {$row['order_code']}\n"
            . "Product     : {$row['product_title']}\n"
            . "Buyer       : {$row['buyer_name']} ({$row['buyer_phone']})\n"
            . "License Key : " . ($row['license_key'] ?: 'N/A') . "\n"
            . "Status      : PAID & VERIFIED\n";
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $row['order_code'] . '-license.txt"');
        echo $cert;
        exit;
    }

    public function paymentWebhook(): void
    {
        header('Content-Type: application/json');
        $raw = (string)file_get_contents('php://input');
        $sig = (string)($_SERVER['HTTP_X_MDANDU_SIGNATURE'] ?? '');
        $pdo = Database::connect();
        $secret = (string)($pdo->query("SELECT value FROM settings WHERE key = 'gateway_webhook_secret'")->fetchColumn() ?: '');

        if (!PaymentGateway::verifyWebhookSignature($raw, $sig, $secret)) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Invalid signature']);
            return;
        }

        $data = json_decode($raw, true);
        $code = trim((string)($data['order_code'] ?? ''));
        $gwRef = trim((string)($data['gateway_ref'] ?? ('WH-' . time())));
        $method = trim((string)($data['payment_method'] ?? 'azampay'));
        $stmt = $pdo->prepare('SELECT id FROM orders WHERE order_code = ?');
        $stmt->execute([$code]);
        $orderId = (int)$stmt->fetchColumn();
        if ($orderId <= 0) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Order not found']);
            return;
        }

        $completed = CommissionEngine::markOrderPaidAndComplete($orderId, $gwRef, $method);
        echo json_encode([
            'ok' => true,
            'order_code' => $completed['order_code'],
            'status' => $completed['status'],
            'license_key' => $completed['license_key'],
        ]);
    }

    public function leaderboard(): void
    {
        $pdo = Database::connect();
        $data = CommissionEngine::getLeaderboard($pdo, 10);
        View::render('leaderboard', [
            'title' => 'Top Promoters Leaderboard',
            'bonusPool' => $data['bonus_pool'],
            'leaders' => $data['leaders'],
        ]);
    }

    public function goSlug(string $slug): void
    {
        $cleanSlug = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $slug));
        $pdo = Database::connect();
        $stmt = $pdo->prepare('
            SELECT s.*, u.ref_code
            FROM short_links s
            JOIN users u ON u.id = s.affiliate_id AND u.is_active = 1
            WHERE s.slug = ?
        ');
        $stmt->execute([$cleanSlug]);
        $row = $stmt->fetch();
        if (!$row) {
            http_response_code(404);
            View::render('error', ['title' => '404', 'message' => 'Short-link hii haikupatikana.']);
            return;
        }

        $pdo->prepare('UPDATE short_links SET clicks = clicks + 1 WHERE id = ?')->execute([(int)$row['id']]);
        CommissionEngine::trackClick(
            (string)$row['ref_code'],
            (int)$row['product_id'],
            hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')),
            (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            (string)($row['tid'] ?? '')
        );

        setcookie('md_aff_ref', (string)$row['ref_code'], time() + 60 * 86400, '/');
        if (!empty($row['tid'])) {
            setcookie('md_aff_tid', (string)$row['tid'], time() + 60 * 86400, '/');
        }

        $url = '/product?id=' . (int)$row['product_id'] . '&ref=' . urlencode((string)$row['ref_code']) . (!empty($row['tid']) ? '&tid=' . urlencode((string)$row['tid']) : '');
        header('Location: ' . $url);
        exit;
    }

    public function setCurrency(): void
    {
        $c = strtoupper(trim((string)($_GET['c'] ?? 'TZS')));
        if (!in_array($c, Currency::supported(), true)) {
            $c = 'TZS';
        }
        setcookie('md_currency', $c, time() + 90 * 86400, '/');
        $back = (string)($_SERVER['HTTP_REFERER'] ?? '/');
        if (!str_starts_with($back, '/') && !str_contains($back, (string)($_SERVER['HTTP_HOST'] ?? 'localhost'))) {
            $back = '/';
        }
        header('Location: ' . $back);
        exit;
    }

    public function submitDispute(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/', null, 'Token ya usalama si sahihi.');
        }
        $code = trim((string)($_POST['order_code'] ?? ''));
        $phone = trim((string)($_POST['buyer_phone'] ?? ''));
        $reason = trim((string)($_POST['reason'] ?? ''));

        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT id FROM orders WHERE order_code = ?');
        $stmt->execute([$code]);
        $orderId = (int)$stmt->fetchColumn();
        if ($orderId <= 0) {
            View::redirect('/', null, 'Oda haikupatikana.');
        }
        try {
            CommissionEngine::createDispute($orderId, $phone, $reason);
            View::redirect('/order/receipt?code=' . urlencode($code), 'Ombi lako la Refund/Dispute limewasilishwa kwa Admin.');
        } catch (\Throwable $e) {
            View::redirect('/order/receipt?code=' . urlencode($code), null, $e->getMessage());
        }
    }

    public function apiCreateOrder(): void
    {
        header('Content-Type: application/json');
        $apiKey = trim((string)($_SERVER['HTTP_X_API_KEY'] ?? ''));
        if ($apiKey === '') {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Missing X-Api-Key header']);
            return;
        }
        $pdo = Database::connect();
        $uStmt = $pdo->prepare('SELECT id FROM users WHERE api_key = ? AND is_active = 1');
        $uStmt->execute([$apiKey]);
        $merchantId = (int)$uStmt->fetchColumn();
        if ($merchantId <= 0) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid API key']);
            return;
        }

        $data = json_decode((string)file_get_contents('php://input'), true) ?: [];
        try {
            $order = CommissionEngine::createOrder([
                'product_id' => (int)($data['product_id'] ?? 0),
                'quantity' => (int)($data['quantity'] ?? 1),
                'buyer_name' => (string)($data['buyer_name'] ?? ''),
                'buyer_phone' => (string)($data['buyer_phone'] ?? ''),
                'buyer_location' => (string)($data['buyer_location'] ?? 'External API'),
                'ref_code' => (string)($data['ref_code'] ?? ''),
                'tid' => (string)($data['tid'] ?? 'api'),
                'payment_method' => (string)($data['payment_method'] ?? 'azampay'),
            ]);
            http_response_code(201);
            echo json_encode([
                'ok' => true,
                'order_code' => $order['order_code'],
                'gross_amount' => (float)$order['gross_amount'],
                'commission_amount' => (float)$order['commission_amount'],
                'status' => $order['status'],
            ]);
        } catch (\Throwable $e) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
    }

    public function dashboard(): void
    {
        $user = Auth::user();
        if (!$user) {
            View::redirect('/login', null, 'Ingia kwanza kuona Dashboard yako.');
        }
        $dest = match ($user['role']) {
            'admin' => '/admin',
            'merchant' => '/merchant',
            'affiliate' => '/affiliate',
            default => '/my-orders',
        };
        View::redirect($dest);
    }

    public function page(string $slug): bool
    {
        $clean = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $slug));
        if ($clean === '') {
            return false;
        }
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT * FROM pages WHERE slug = ? AND is_published = 1');
        $stmt->execute([$clean]);
        $pg = $stmt->fetch();
        if (!$pg) {
            return false;
        }
        View::render('page', [
            'title' => $pg['title'],
            'metaDescription' => $pg['meta_description'] ?? '',
            'page' => $pg,
        ]);
        return true;
    }

    public function storefront(string $refCode): void
    {
        $code = strtoupper(preg_replace('/[^a-zA-Z0-9_-]/', '', $refCode));
        $pdo = Database::connect();
        $uStmt = $pdo->prepare('SELECT * FROM users WHERE ref_code = ? AND is_active = 1');
        $uStmt->execute([$code]);
        $owner = $uStmt->fetch();
        if (!$owner) {
            http_response_code(404);
            View::render('error', ['title' => '404', 'message' => 'Duka au ukurasa wa promoter haujapatikana.']);
            return;
        }

        if ($owner['role'] === 'merchant') {
            $pStmt = $pdo->prepare('SELECT p.*, u.name AS merchant_name, u.is_verified AS merchant_verified FROM products p JOIN users u ON u.id = p.merchant_id WHERE p.merchant_id = ? AND p.is_active = 1 ORDER BY p.gravity_score DESC');
            $pStmt->execute([(int)$owner['id']]);
            $products = $pStmt->fetchAll();
        } else {
            $products = $pdo->query('SELECT p.*, u.name AS merchant_name, u.is_verified AS merchant_verified FROM products p JOIN users u ON u.id = p.merchant_id WHERE p.is_active = 1 ORDER BY p.gravity_score DESC LIMIT 12')->fetchAll();
        }

        View::render('store', [
            'title' => $owner['name'] . ' — Storefront',
            'owner' => $owner,
            'products' => $products,
        ]);
    }
}
