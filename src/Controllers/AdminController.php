<?php

namespace App\Controllers;

use App\Auth;
use App\CommissionEngine;
use App\Database;
use App\View;

class AdminController
{
    private function requireAdmin(): array
    {
        $user = Auth::user();
        if (!$user || $user['role'] !== 'admin') {
            View::redirect('/login', null, 'Ukurasa huu ni wa Admin pekee.');
        }
        return $user;
    }

    private function logAudit(\PDO $pdo, int $adminId, string $action, string $details): void
    {
        $pdo->prepare('INSERT INTO admin_audit_logs (admin_id, action, details, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$adminId, $action, $details, time()]);
    }

    private function redirectTab(string $tab, ?string $ok = null, ?string $err = null): never
    {
        View::redirect('/admin?tab=' . urlencode($tab), $ok, $err);
    }

    public function dashboard(): void
    {
        $this->requireAdmin();
        $pdo = Database::connect();
        $tab = trim((string)($_GET['tab'] ?? 'overview'));
        $orderStatus = trim((string)($_GET['status'] ?? ''));

        $stats = [
            'users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'affiliates' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'affiliate'")->fetchColumn(),
            'merchants' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'merchant'")->fetchColumn(),
            'products' => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
            'orders_completed' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn(),
            'gmv' => (float)$pdo->query("SELECT COALESCE(SUM(gross_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn(),
            'commissions_paid' => (float)$pdo->query("SELECT COALESCE(SUM(commission_amount), 0) FROM orders WHERE status = 'completed'")->fetchColumn(),
            'platform_fee_pct' => CommissionEngine::getPlatformFeePercent($pdo),
            'tier2_override_pct' => CommissionEngine::getTier2OverridePercent($pdo),
            'bonus_pool' => (float)($pdo->query("SELECT value FROM settings WHERE key = 'monthly_bonus_pool'")->fetchColumn() ?: 250000),
            'notification_webhook_url' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'notification_webhook_url'")->fetchColumn() ?: ''),
            'gateway_mode' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'gateway_mode'")->fetchColumn() ?: 'sandbox'),
            'azampay_client_id' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'azampay_client_id'")->fetchColumn() ?: ''),
            'azampay_api_key' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'azampay_api_key'")->fetchColumn() ?: ''),
            'mpesa_shortcode' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'mpesa_shortcode'")->fetchColumn() ?: ''),
            'site_name' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'site_name'")->fetchColumn() ?: 'MdanduBank'),
            'site_domain' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'site_domain'")->fetchColumn() ?: 'http://localhost:8080'),
            'site_tagline' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'site_tagline'")->fetchColumn() ?: ''),
            'support_email' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'support_email'")->fetchColumn() ?: ''),
            'support_phone' => (string)($pdo->query("SELECT value FROM settings WHERE key = 'support_phone'")->fetchColumn() ?: ''),
            'pending_payouts' => (int)$pdo->query("SELECT COUNT(*) FROM payouts WHERE status = 'pending'")->fetchColumn(),
            'open_disputes' => (int)$pdo->query("SELECT COUNT(*) FROM disputes WHERE status = 'open'")->fetchColumn(),
            'open_tickets' => (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status = 'open'")->fetchColumn(),
        ];

        $payouts = $pdo->query('SELECT po.*, u.name AS user_name, u.role AS user_role FROM payouts po JOIN users u ON u.id = po.user_id ORDER BY po.status ASC, po.created_at DESC LIMIT 40')->fetchAll();
        $oWhere = in_array($orderStatus, ['pending', 'shipped', 'completed', 'cancelled'], true) ? " WHERE o.status = '" . $orderStatus . "'" : '';
        $orders = $pdo->query('SELECT o.*, p.title AS product_title, m.name AS merchant_name, a.name AS affiliate_name FROM orders o JOIN products p ON p.id = o.product_id JOIN users m ON m.id = o.merchant_id LEFT JOIN users a ON a.id = o.affiliate_id' . $oWhere . ' ORDER BY o.created_at DESC LIMIT 40')->fetchAll();
        $fraudAlerts = $pdo->query('SELECT f.*, o.order_code, u.name AS affiliate_name, u.ref_code FROM fraud_alerts f LEFT JOIN orders o ON o.id = f.order_id LEFT JOIN users u ON u.id = f.affiliate_id ORDER BY f.created_at DESC LIMIT 25')->fetchAll();
        $notifications = $pdo->query('SELECT * FROM notifications_log ORDER BY created_at DESC LIMIT 30')->fetchAll();
        $subscriptions = $pdo->query('SELECT s.*, p.title AS product_title FROM subscriptions s JOIN products p ON p.id = s.product_id ORDER BY s.created_at DESC LIMIT 25')->fetchAll();
        $disputes = $pdo->query('SELECT d.*, o.order_code, o.gross_amount, p.title AS product_title FROM disputes d JOIN orders o ON o.id = d.order_id JOIN products p ON p.id = o.product_id ORDER BY d.status ASC, d.created_at DESC LIMIT 30')->fetchAll();
        $usersList = $pdo->query('SELECT id, name, email, phone, role, ref_code, wallet_balance, is_active, is_verified, created_at FROM users ORDER BY created_at DESC LIMIT 50')->fetchAll();
        $tickets = $pdo->query('SELECT t.*, u.name AS user_name, u.role AS user_role FROM support_tickets t JOIN users u ON u.id = t.user_id ORDER BY t.status ASC, t.updated_at DESC LIMIT 30')->fetchAll();
        $productsList = $pdo->query('SELECT p.*, u.name AS merchant_name FROM products p JOIN users u ON u.id = p.merchant_id ORDER BY p.created_at DESC LIMIT 50')->fetchAll();
        $auditLogs = $pdo->query('SELECT l.*, u.name AS admin_name FROM admin_audit_logs l JOIN users u ON u.id = l.admin_id ORDER BY l.created_at DESC LIMIT 40')->fetchAll();
        $pagesList = $pdo->query('SELECT * FROM pages ORDER BY id ASC')->fetchAll();

        View::render('admin', [
            'title' => 'Admin Control Panel',
            'tab' => $tab,
            'orderStatus' => $orderStatus,
            'stats' => $stats,
            'payouts' => $payouts,
            'orders' => $orders,
            'fraudAlerts' => $fraudAlerts,
            'notifications' => $notifications,
            'subscriptions' => $subscriptions,
            'disputes' => $disputes,
            'usersList' => $usersList,
            'tickets' => $tickets,
            'productsList' => $productsList,
            'auditLogs' => $auditLogs,
            'pagesList' => $pagesList,
        ]);
    }

    public function processPayout(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        try {
            CommissionEngine::processPayout(
                (int)($_POST['payout_id'] ?? 0),
                (string)($_POST['action'] ?? ''),
                (string)($_POST['admin_note'] ?? '')
            );
            View::redirect('/admin', 'Ombi la malipo limeshughulikiwa!');
        } catch (\Throwable $e) {
            View::redirect('/admin', null, $e->getMessage());
        }
    }

    public function updateFee(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        $pct = max(0.0, min(30.0, round((float)($_POST['platform_fee_percent'] ?? 5), 2)));
        $pdo = Database::connect();
        $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES ('platform_fee_percent', ?)")->execute([(string)$pct]);
        View::redirect('/admin', 'Kamisheni ya mfumo imesasishwa kuwa ' . $pct . '%.');
    }

    public function updateBonusPool(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        $pool = max(0.0, round((float)($_POST['monthly_bonus_pool'] ?? 250000), 2));
        $pdo = Database::connect();
        $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES ('monthly_bonus_pool', ?)")->execute([(string)$pool]);
        View::redirect('/admin', 'Monthly Bonus Pool imesasishwa kuwa TZS ' . number_format($pool) . '.');
    }

    public function updateNotificationWebhook(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        $url = trim((string)($_POST['notification_webhook_url'] ?? ''));
        $pdo = Database::connect();
        $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES ('notification_webhook_url', ?)")->execute([$url]);
        View::redirect('/admin', 'Webhook ya arifa (WhatsApp/SMS/Email) imehifadhiwa.');
    }

    public function updateGatewayConfig(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        $pdo = Database::connect();
        $mode = ($_POST['gateway_mode'] ?? 'sandbox') === 'live' ? 'live' : 'sandbox';
        $pairs = [
            'gateway_mode' => $mode,
            'azampay_client_id' => trim((string)($_POST['azampay_client_id'] ?? '')),
            'azampay_api_key' => trim((string)($_POST['azampay_api_key'] ?? '')),
            'mpesa_shortcode' => trim((string)($_POST['mpesa_shortcode'] ?? '')),
        ];
        $stmt = $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
        foreach ($pairs as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        View::redirect('/admin', 'Mipangilio ya Payment Gateway (' . strtoupper($mode) . ') imehifadhiwa.');
    }

    public function resolveDispute(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        try {
            CommissionEngine::resolveDispute(
                (int)($_POST['dispute_id'] ?? 0),
                (string)($_POST['action'] ?? ''),
                (string)($_POST['admin_note'] ?? '')
            );
            View::redirect('/admin', 'Dispute imeshughulikiwa kikamilifu!');
        } catch (\Throwable $e) {
            View::redirect('/admin', null, $e->getMessage());
        }
    }

    public function distributeBonusPool(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        try {
            $awarded = CommissionEngine::distributeMonthlyBonusPool();
            View::redirect('/admin', 'Monthly Bonus Pool imegawanywa kwa washindi ' . count($awarded) . '!');
        } catch (\Throwable $e) {
            View::redirect('/admin', null, $e->getMessage());
        }
    }

    public function toggleUserActive(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid === (int)$admin['id']) {
            View::redirect('/admin', null, 'Huwezi kujifungia akaunti yako mwenyewe.');
        }
        $pdo = Database::connect();
        $cur = (int)$pdo->query('SELECT is_active FROM users WHERE id = ' . $uid)->fetchColumn();
        $next = $cur === 1 ? 0 : 1;
        $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$next, $uid]);
        View::redirect('/admin', $next === 1 ? 'Akaunti ya mtumiaji imefunguliwa.' : 'Akaunti ya mtumiaji imefungiwa.');
    }

    public function toggleUserVerified(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        $uid = (int)($_POST['user_id'] ?? 0);
        $pdo = Database::connect();
        $cur = (int)$pdo->query('SELECT is_verified FROM users WHERE id = ' . $uid)->fetchColumn();
        $next = $cur === 1 ? 0 : 1;
        $pdo->prepare('UPDATE users SET is_verified = ? WHERE id = ?')->execute([$next, $uid]);
        View::redirect('/admin', $next === 1 ? 'Verified Badge (✓) imetolewa!' : 'Verified Badge imeondolewa.');
    }

    public function replyTicket(): void
    {
        $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/admin', null, 'Token ya usalama si sahihi.');
        }
        $tid = (int)($_POST['ticket_id'] ?? 0);
        $reply = trim((string)($_POST['admin_reply'] ?? ''));
        if ($tid <= 0 || $reply === '') {
            View::redirect('/admin', null, 'Andika jibu la tiketi.');
        }
        $pdo = Database::connect();
        $pdo->prepare("UPDATE support_tickets SET admin_reply = ?, status = 'answered', updated_at = ? WHERE id = ?")
            ->execute([$reply, time(), $tid]);
        $admin = Auth::user();
        $this->logAudit($pdo, (int)$admin['id'], 'reply_ticket', 'Ticket #' . $tid);
        $this->redirectTab('tickets', 'Jibu la Support Ticket limetumwa!');
    }

    public function updateTier2(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('bonus', null, 'Token ya usalama si sahihi.');
        }
        $pct = max(0.0, min(20.0, round((float)($_POST['tier2_override_percent'] ?? 5), 2)));
        $pdo = Database::connect();
        $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES ('tier2_override_percent', ?)")->execute([(string)$pct]);
        $this->logAudit($pdo, (int)$admin['id'], 'update_tier2', $pct . '%');
        $this->redirectTab('bonus', 'Tier-2 Override imesasishwa kuwa ' . $pct . '%.');
    }

    public function adjustWallet(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('wallet', null, 'Token ya usalama si sahihi.');
        }
        $uid = (int)($_POST['user_id'] ?? 0);
        $type = ($_POST['adjust_type'] ?? 'credit') === 'debit' ? 'debit' : 'credit';
        $amount = round((float)($_POST['amount'] ?? 0), 2);
        $note = trim((string)($_POST['note'] ?? 'Admin adjustment'));

        if ($uid <= 0 || $amount <= 0) {
            $this->redirectTab('wallet', null, 'Chagua mtumiaji na weka kiasi halali.');
        }

        $pdo = Database::connect();
        $curBal = (float)$pdo->query('SELECT wallet_balance FROM users WHERE id = ' . $uid)->fetchColumn();
        $delta = $type === 'debit' ? -$amount : $amount;
        $newBal = round($curBal + $delta, 2);
        if ($newBal < 0) {
            $this->redirectTab('wallet', null, 'Salio haliwezi kuwa chini ya 0.');
        }

        $pdo->prepare('UPDATE users SET wallet_balance = ? WHERE id = ?')->execute([$newBal, $uid]);
        $pdo->prepare('INSERT INTO wallet_ledger (user_id, order_id, tx_type, amount, balance_after, note, created_at) VALUES (?, NULL, ?, ?, ?, ?, ?)')
            ->execute([$uid, 'admin_' . $type, $delta, $newBal, $note, time()]);
        $this->logAudit($pdo, (int)$admin['id'], 'adjust_wallet', "User #{$uid} {$type} TZS {$amount}: {$note}");
        $this->redirectTab('wallet', 'Salio la mtumiaji limerekebishwa kikamilifu!');
    }

    public function toggleProductActive(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('products', null, 'Token ya usalama si sahihi.');
        }
        $pid = (int)($_POST['product_id'] ?? 0);
        $pdo = Database::connect();
        $cur = (int)$pdo->query('SELECT is_active FROM products WHERE id = ' . $pid)->fetchColumn();
        $next = $cur === 1 ? 0 : 1;
        $pdo->prepare('UPDATE products SET is_active = ? WHERE id = ?')->execute([$next, $pid]);
        $this->logAudit($pdo, (int)$admin['id'], 'toggle_product', "Product #{$pid} => " . ($next ? 'active' : 'paused'));
        $this->redirectTab('products', $next ? 'Bidhaa imewashwa sokoni.' : 'Bidhaa imesitishwa na Admin.');
    }

    public function completeOrder(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('orders', null, 'Token ya usalama si sahihi.');
        }
        $oid = (int)($_POST['order_id'] ?? 0);
        try {
            CommissionEngine::completeOrderAndCreditCommission($oid, (int)$admin['id'], 'admin');
            $this->logAudit(Database::connect(), (int)$admin['id'], 'complete_order', "Order #{$oid}");
            $this->redirectTab('orders', 'Oda imethibitishwa na kamisheni kugawanywa!');
        } catch (\Throwable $e) {
            $this->redirectTab('orders', null, $e->getMessage());
        }
    }

    public function cancelOrder(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('orders', null, 'Token ya usalama si sahihi.');
        }
        $oid = (int)($_POST['order_id'] ?? 0);
        try {
            CommissionEngine::cancelOrder($oid, (int)$admin['id'], 'admin');
            $this->logAudit(Database::connect(), (int)$admin['id'], 'cancel_order', "Order #{$oid}");
            $this->redirectTab('orders', 'Oda imeghairiwa na stock imerejeshwa.');
        } catch (\Throwable $e) {
            $this->redirectTab('orders', null, $e->getMessage());
        }
    }

    public function updateSiteDomain(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('pages', null, 'Token ya usalama si sahihi.');
        }
        $pdo = Database::connect();
        $pairs = [
            'site_name' => trim((string)($_POST['site_name'] ?? 'MdanduBank')) ?: 'MdanduBank',
            'site_domain' => rtrim(trim((string)($_POST['site_domain'] ?? 'http://localhost:8080')), '/'),
            'site_tagline' => trim((string)($_POST['site_tagline'] ?? '')),
            'support_email' => trim((string)($_POST['support_email'] ?? '')),
            'support_phone' => trim((string)($_POST['support_phone'] ?? '')),
        ];
        $stmt = $pdo->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)');
        foreach ($pairs as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        $this->logAudit($pdo, (int)$admin['id'], 'update_site_domain', $pairs['site_name'] . ' @ ' . $pairs['site_domain']);
        $this->redirectTab('pages', 'Mipangilio ya Domain na Tovuti imehifadhiwa!');
    }

    public function savePage(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('pages', null, 'Token ya usalama si sahihi.');
        }
        $id = (int)($_POST['page_id'] ?? 0);
        $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
        $slug = trim((string)preg_replace('/[^a-z0-9_-]+/', '-', $slug), '-');
        $title = trim((string)($_POST['title'] ?? ''));
        $meta = trim((string)($_POST['meta_description'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $inNav = !empty($_POST['show_in_nav']) ? 1 : 0;
        $inFooter = !empty($_POST['show_in_footer']) ? 1 : 0;
        $pub = !empty($_POST['is_published']) ? 1 : 0;

        if ($slug === '' || $title === '') {
            $this->redirectTab('pages', null, 'Weka Slug (mf. about) na Kichwa cha Ukurasa.');
        }

        $pdo = Database::connect();
        $now = time();
        try {
            if ($id > 0) {
                $pdo->prepare('UPDATE pages SET slug=?, title=?, meta_description=?, content=?, show_in_nav=?, show_in_footer=?, is_published=?, updated_at=? WHERE id=?')
                    ->execute([$slug, $title, $meta, $content, $inNav, $inFooter, $pub, $now, $id]);
            } else {
                $pdo->prepare('INSERT INTO pages (slug, title, meta_description, content, show_in_nav, show_in_footer, is_published, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$slug, $title, $meta, $content, $inNav, $inFooter, $pub, $now, $now]);
            }
            $this->logAudit($pdo, (int)$admin['id'], 'save_page', '/' . $slug);
            $this->redirectTab('pages', 'Ukurasa /' . $slug . ' umehifadhiwa!');
        } catch (\Throwable $e) {
            $this->redirectTab('pages', null, 'Slug "' . $slug . '" tayari inatumika.');
        }
    }

    public function deletePage(): void
    {
        $admin = $this->requireAdmin();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            $this->redirectTab('pages', null, 'Token ya usalama si sahihi.');
        }
        $id = (int)($_POST['page_id'] ?? 0);
        $pdo = Database::connect();
        $pdo->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
        $this->logAudit($pdo, (int)$admin['id'], 'delete_page', 'Page #' . $id);
        $this->redirectTab('pages', 'Ukurasa umefutwa.');
    }
}
