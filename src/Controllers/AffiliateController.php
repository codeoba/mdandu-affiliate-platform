<?php

namespace App\Controllers;

use App\Auth;
use App\CommissionEngine;
use App\Database;
use App\View;

class AffiliateController
{
    private function requireAffiliate(): array
    {
        $user = Auth::user();
        if (!$user || !in_array($user['role'], ['affiliate', 'admin'], true)) {
            View::redirect('/login', null, 'Ingia kama Affiliate / Promoter kuona ukurasa huu.');
        }
        return $user;
    }

    public function dashboard(): void
    {
        $user = $this->requireAffiliate();
        $pdo = Database::connect();

        $clicks = (int)$pdo->query('SELECT COUNT(*) FROM clicks WHERE affiliate_id = ' . (int)$user['id'])->fetchColumn();
        $ordersStmt = $pdo->prepare('
            SELECT o.*, p.title AS product_title
            FROM orders o
            JOIN products p ON p.id = o.product_id
            WHERE o.affiliate_id = ?
            ORDER BY o.created_at DESC LIMIT 30
        ');
        $ordersStmt->execute([(int)$user['id']]);
        $orders = $ordersStmt->fetchAll();

        $completedCount = 0;
        $pendingComm = 0.0;
        foreach ($orders as $o) {
            if ($o['status'] === 'completed') {
                $completedCount++;
            } elseif (in_array($o['status'], ['pending', 'shipped'], true)) {
                $pendingComm += (float)$o['commission_amount'];
            }
        }

        $products = $pdo->query('SELECT p.*, u.name AS merchant_name FROM products p JOIN users u ON u.id = p.merchant_id WHERE p.is_active = 1 ORDER BY p.created_at DESC')->fetchAll();

        $payoutStmt = $pdo->prepare('SELECT * FROM payouts WHERE user_id = ? ORDER BY created_at DESC LIMIT 15');
        $payoutStmt->execute([(int)$user['id']]);
        $payouts = $payoutStmt->fetchAll();

        $ledgerStmt = $pdo->prepare('SELECT * FROM wallet_ledger WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
        $ledgerStmt->execute([(int)$user['id']]);
        $ledger = $ledgerStmt->fetchAll();

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $baseUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8080');
        $analytics = CommissionEngine::getAffiliateAnalytics($pdo, (int)$user['id']);

        $slStmt = $pdo->prepare('
            SELECT s.*, p.title AS product_title
            FROM short_links s
            JOIN products p ON p.id = s.product_id
            WHERE s.affiliate_id = ?
            ORDER BY s.created_at DESC LIMIT 30
        ');
        $slStmt->execute([(int)$user['id']]);
        $shortLinks = $slStmt->fetchAll();

        $promoAssets = $pdo->query('SELECT pa.*, p.title AS product_title FROM promo_assets pa JOIN products p ON p.id = pa.product_id ORDER BY pa.created_at DESC LIMIT 30')->fetchAll();

        $subStmt = $pdo->prepare('SELECT s.*, p.title AS product_title FROM subscriptions s JOIN products p ON p.id = s.product_id WHERE s.affiliate_id = ? ORDER BY s.created_at DESC LIMIT 20');
        $subStmt->execute([(int)$user['id']]);
        $subscriptions = $subStmt->fetchAll();

        View::render('affiliate', [
            'title' => 'Affiliate Analytics & HopLinks',
            'user' => $user,
            'clicks' => $analytics['clicks'],
            'completedCount' => $analytics['completed'],
            'conversionRate' => $analytics['conversion_rate'],
            'epc' => $analytics['epc'],
            'days' => $analytics['days'],
            'tidBreakdown' => $analytics['tid_breakdown'],
            'subAffiliates' => $analytics['sub_affiliates'],
            'tier2Earned' => $analytics['tier2_earned'],
            'pendingComm' => $pendingComm,
            'orders' => $orders,
            'products' => $products,
            'payouts' => $payouts,
            'ledger' => $ledger,
            'shortLinks' => $shortLinks,
            'promoAssets' => $promoAssets,
            'subscriptions' => $subscriptions,
            'baseUrl' => $baseUrl,
        ]);
    }

    public function requestPayout(): void
    {
        $user = $this->requireAffiliate();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/affiliate', null, 'Token ya usalama si sahihi.');
        }

        try {
            CommissionEngine::requestPayout(
                (int)$user['id'],
                (float)($_POST['amount'] ?? 0),
                (string)($_POST['method'] ?? 'M-Pesa'),
                (string)($_POST['account'] ?? '')
            );
            View::redirect('/affiliate', 'Ombi lako la kutoa pesa limewasilishwa!');
        } catch (\Throwable $e) {
            View::redirect('/affiliate', null, $e->getMessage());
        }
    }

    public function createShortLink(): void
    {
        $user = $this->requireAffiliate();
        if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            View::redirect('/affiliate', null, 'Token ya usalama si sahihi.');
        }

        $productId = (int)($_POST['product_id'] ?? 0);
        $rawSlug = trim((string)($_POST['slug'] ?? ''));
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $rawSlug));
        if ($slug === '') {
            $slug = 'go-' . strtolower(bin2hex(random_bytes(3)));
        }
        $tid = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['tid'] ?? '')), 0, 40);

        $pdo = Database::connect();
        $pCheck = $pdo->prepare('SELECT id FROM products WHERE id = ? AND is_active = 1');
        $pCheck->execute([$productId]);
        if (!$pCheck->fetchColumn()) {
            View::redirect('/affiliate', null, 'Chagua bidhaa halali ya kutengenezea Short-Link.');
        }

        try {
            $ins = $pdo->prepare('INSERT INTO short_links (slug, affiliate_id, product_id, tid, clicks, created_at) VALUES (?, ?, ?, ?, 0, ?)');
            $ins->execute([$slug, (int)$user['id'], $productId, $tid, time()]);
            View::redirect('/affiliate', 'Short-link /go/' . $slug . ' imeundwa kikamilifu!');
        } catch (\Throwable $e) {
            View::redirect('/affiliate', null, 'Slug "' . $slug . '" tayari inatumika. Chagua jina jingine.');
        }
    }
}
