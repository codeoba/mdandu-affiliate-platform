<?php

namespace App;

class View
{
    public static function render(string $template, array $data = []): void
    {
        $data['currentUser'] = Auth::user();
        $data['csrf'] = Auth::csrfToken();
        $data['flashSuccess'] = $_SESSION['flash_success'] ?? null;
        $data['flashError'] = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        try {
            $pdo = Database::connect();
            $siteRows = $pdo->query("SELECT key, value FROM settings WHERE key IN ('site_name','site_domain','site_tagline','support_email','support_phone')")->fetchAll(\PDO::FETCH_KEY_PAIR);
            $data['siteConfig'] = [
                'name' => $siteRows['site_name'] ?? 'MdanduBank',
                'domain' => rtrim((string)($siteRows['site_domain'] ?? Url::siteDomain()), '/'),
                'tagline' => $siteRows['site_tagline'] ?? 'ClickBank-Style Performance Affiliate & Vendor Marketplace',
                'email' => $siteRows['support_email'] ?? 'support@mdandu.co.tz',
                'phone' => $siteRows['support_phone'] ?? '+255 712 000 001',
            ];
            $data['navPages'] = $pdo->query('SELECT slug, title FROM pages WHERE is_published = 1 AND show_in_nav = 1 ORDER BY id ASC')->fetchAll();
            $data['footerPages'] = $pdo->query('SELECT slug, title FROM pages WHERE is_published = 1 AND show_in_footer = 1 ORDER BY id ASC')->fetchAll();
        } catch (\Throwable $e) {
            $data['siteConfig'] = ['name' => 'MdanduBank', 'domain' => Url::siteDomain(), 'tagline' => '', 'email' => '', 'phone' => ''];
            $data['navPages'] = [];
            $data['footerPages'] = [];
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../views/' . $template . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../views/layout.php';
    }

    public static function e(mixed $val): string
    {
        return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function money(float|int|string $amount): string
    {
        return Currency::format((float)$amount);
    }

    public static function redirect(string $path, ?string $success = null, ?string $error = null): never
    {
        Auth::startSession();
        if ($success !== null) {
            $_SESSION['flash_success'] = $success;
        }
        if ($error !== null) {
            $_SESSION['flash_error'] = $error;
        }
        header('Location: ' . $path);
        exit;
    }
}
