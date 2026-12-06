<?php

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\View;

class AccountController
{
    private function requireUser(): array
    {
        $user = Auth::user();
        if (!$user) {
            View::redirect('/login', null, 'Ingia kwanza kwenye akaunti yako.');
        }
        return $user;
    }

    private function fetchUserOrders(\PDO $pdo, array $user): array
    {
        $digits = preg_replace('/\D+/', '', (string)($user['phone'] ?? ''));
        $tail = strlen($digits) >= 9 ? substr($digits, -9) : $digits;
        if ($tail === '') {
            return [];
        }
        $stmt = $pdo->prepare('
            SELECT o.*, p.title AS product_title, p.product_type
            FROM orders o
            JOIN products p ON p.id = o.product_id
            WHERE REPLACE(REPLACE(o.buyer_phone, "+", ""), " ", "") LIKE ?
            ORDER BY o.created_at DESC
            LIMIT 40
        ');
        $stmt->execute(['%' . $tail]);
        return $stmt->fetchAll();
    }

    public function profile(): void
    {
        $user = $this->requireUser();
        $pdo = Database::connect();
        $myOrders = $this->fetchUserOrders($pdo, $user);

        View::render('profile', [
            'title' => 'Wasifu & Mipangilio ya Akaunti',
            'user' => $user,
            'myOrders' => $myOrders,
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->requireUser();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/profile', null, 'Token ya usalama si sahihi.');
        }

        $avatarUrl = '';
        if (!empty($_FILES['avatar']['tmp_name']) && (int)$_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string)$_FILES['avatar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && (int)$_FILES['avatar']['size'] <= 2 * 1024 * 1024) {
                $dir = __DIR__ . '/../../public/uploads/avatars';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $fname = 'av_' . (int)$user['id'] . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dir . '/' . $fname)) {
                    $avatarUrl = '/uploads/avatars/' . $fname;
                }
            }
        }

        try {
            Auth::updateProfile((int)$user['id'], [
                'name' => $_POST['name'] ?? '',
                'phone' => $_POST['phone'] ?? '',
                'location' => $_POST['location'] ?? '',
                'bio' => $_POST['bio'] ?? '',
                'payout_method' => $_POST['payout_method'] ?? 'M-Pesa',
                'payout_account' => $_POST['payout_account'] ?? '',
                'avatar_url' => $avatarUrl,
            ]);
            View::redirect('/profile', 'Taarifa za wasifu na mipangilio ya malipo zimehifadhiwa!');
        } catch (\Throwable $e) {
            View::redirect('/profile', null, $e->getMessage());
        }
    }

    public function changePassword(): void
    {
        $user = $this->requireUser();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/profile', null, 'Token ya usalama si sahihi.');
        }

        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if ($new !== $confirm) {
            View::redirect('/profile', null, 'Nenosiri jipya na uthibitisho havifanani.');
        }

        try {
            Auth::changePassword((int)$user['id'], (string)($_POST['current_password'] ?? ''), $new);
            View::redirect('/profile', 'Nenosiri lako limebadilishwa kikamilifu!');
        } catch (\Throwable $e) {
            View::redirect('/profile', null, $e->getMessage());
        }
    }

    public function myOrders(): void
    {
        $user = $this->requireUser();
        $pdo = Database::connect();
        $orders = $this->fetchUserOrders($pdo, $user);

        View::render('my_orders', [
            'title' => 'Oda Zangu (My Purchases)',
            'user' => $user,
            'orders' => $orders,
        ]);
    }

    public function watchlist(): void
    {
        $user = $this->requireUser();
        $pdo = Database::connect();
        $stmt = $pdo->prepare('
            SELECT p.*, u.name AS merchant_name, u.is_verified AS merchant_verified, w.created_at AS saved_at
            FROM watchlist w
            JOIN products p ON p.id = w.product_id
            JOIN users u ON u.id = p.merchant_id
            WHERE w.user_id = ? AND p.is_active = 1
            ORDER BY w.created_at DESC
        ');
        $stmt->execute([(int)$user['id']]);
        $items = $stmt->fetchAll();

        View::render('watchlist', [
            'title' => 'Bidhaa Zilizohifadhiwa (Watchlist)',
            'user' => $user,
            'items' => $items,
        ]);
    }

    public function toggleWatchlist(): void
    {
        $user = $this->requireUser();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/', null, 'Token ya usalama si sahihi.');
        }
        $pid = (int)($_POST['product_id'] ?? 0);
        $back = (string)($_POST['back'] ?? '/watchlist');
        $pdo = Database::connect();
        $chk = $pdo->prepare('SELECT id FROM watchlist WHERE user_id = ? AND product_id = ?');
        $chk->execute([(int)$user['id'], $pid]);
        $id = (int)$chk->fetchColumn();
        if ($id > 0) {
            $pdo->prepare('DELETE FROM watchlist WHERE id = ?')->execute([$id]);
            View::redirect($back, 'Bidhaa imeondolewa kwenye Watchlist.');
        } else {
            $pdo->prepare('INSERT OR IGNORE INTO watchlist (user_id, product_id, created_at) VALUES (?, ?, ?)')->execute([(int)$user['id'], $pid, time()]);
            View::redirect($back, 'Bidhaa imehifadhiwa kwenye Watchlist yako!');
        }
    }

    public function support(): void
    {
        $user = $this->requireUser();
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY updated_at DESC LIMIT 30');
        $stmt->execute([(int)$user['id']]);
        $tickets = $stmt->fetchAll();

        View::render('support', [
            'title' => 'Msaada & Support Tickets',
            'user' => $user,
            'tickets' => $tickets,
        ]);
    }

    public function createTicket(): void
    {
        $user = $this->requireUser();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/support', null, 'Token ya usalama si sahihi.');
        }
        $subject = trim((string)($_POST['subject'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($subject === '' || $message === '') {
            View::redirect('/support', null, 'Jaza kichwa cha ujumbe na maelezo.');
        }
        $pdo = Database::connect();
        $now = time();
        $pdo->prepare("INSERT INTO support_tickets (user_id, subject, message, status, created_at, updated_at) VALUES (?, ?, ?, 'open', ?, ?)")
            ->execute([(int)$user['id'], $subject, $message, $now, $now]);
        View::redirect('/support', 'Tiketi yako ya msaada imetumwa kwa Admin!');
    }

    public function exportCsv(): void
    {
        $user = $this->requireUser();
        $type = (string)($_GET['type'] ?? 'orders');
        $pdo = Database::connect();
        $uid = (int)$user['id'];
        $role = (string)$user['role'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mdandubank_' . $type . '_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');

        if ($type === 'ledger') {
            fputcsv($out, ['ID', 'Type', 'Amount (TZS)', 'Balance After', 'Note', 'Date']);
            $sql = $role === 'admin'
                ? 'SELECT id, tx_type, amount, balance_after, note, created_at FROM wallet_ledger ORDER BY created_at DESC LIMIT 500'
                : 'SELECT id, tx_type, amount, balance_after, note, created_at FROM wallet_ledger WHERE user_id = ' . $uid . ' ORDER BY created_at DESC LIMIT 500';
            foreach ($pdo->query($sql)->fetchAll() as $r) {
                fputcsv($out, [$r['id'], $r['tx_type'], $r['amount'], $r['balance_after'], $r['note'], date('Y-m-d H:i', (int)$r['created_at'])]);
            }
        } elseif ($type === 'payouts') {
            fputcsv($out, ['ID', 'Amount (TZS)', 'Method', 'Account', 'Status', 'Date']);
            $sql = $role === 'admin'
                ? 'SELECT id, amount, method, account, status, created_at FROM payouts ORDER BY created_at DESC LIMIT 500'
                : 'SELECT id, amount, method, account, status, created_at FROM payouts WHERE user_id = ' . $uid . ' ORDER BY created_at DESC LIMIT 500';
            foreach ($pdo->query($sql)->fetchAll() as $r) {
                fputcsv($out, [$r['id'], $r['amount'], $r['method'], $r['account'], $r['status'], date('Y-m-d H:i', (int)$r['created_at'])]);
            }
        } else {
            fputcsv($out, ['Order Code', 'Product', 'Buyer', 'Gross (TZS)', 'Commission (TZS)', 'Merchant Net', 'Status', 'Date']);
            $where = $role === 'admin' ? '1=1' : ($role === 'merchant' ? 'o.merchant_id = ' . $uid : 'o.affiliate_id = ' . $uid);
            $sql = "SELECT o.order_code, p.title, o.buyer_name, o.gross_amount, o.commission_amount, o.merchant_net, o.status, o.created_at FROM orders o JOIN products p ON p.id = o.product_id WHERE {$where} ORDER BY o.created_at DESC LIMIT 500";
            foreach ($pdo->query($sql)->fetchAll() as $r) {
                fputcsv($out, [$r['order_code'], $r['title'], $r['buyer_name'], $r['gross_amount'], $r['commission_amount'], $r['merchant_net'], $r['status'], date('Y-m-d H:i', (int)$r['created_at'])]);
            }
        }
        fclose($out);
        exit;
    }
}
