<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = substr($class, strlen($prefix));
    $file = __DIR__ . '/../src/' . str_replace('\\', '/', $rel) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use App\Auth;
use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AffiliateController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\MerchantController;
use App\Url;
use App\View;

Auth::startSession();

$path = Url::requestPath();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (($path === '/' || $path === '/marketplace') && $method === 'GET') {
    (new HomeController())->index();
} elseif ($path === '/dashboard' && $method === 'GET') {
    (new HomeController())->dashboard();
} elseif ($method === 'GET' && preg_match('#^/store/([a-zA-Z0-9_-]+)$#', $path, $stMatch)) {
    (new HomeController())->storefront($stMatch[1]);
} elseif ($method === 'GET' && preg_match('#^/p/([a-zA-Z0-9_-]+)$#', $path, $pgMatch)) {
    if (!(new HomeController())->page($pgMatch[1])) {
        http_response_code(404);
        View::render('error', ['title' => '404', 'message' => 'Ukurasa haujapatikana.']);
    }
} elseif ($method === 'GET' && preg_match('#^/product/(\d+)$#', $path, $prMatch)) {
    (new HomeController())->product((int)$prMatch[1]);
} elseif ($path === '/leaderboard' && $method === 'GET') {
    (new HomeController())->leaderboard();
} elseif ($path === '/currency' && $method === 'GET') {
    (new HomeController())->setCurrency();
} elseif ($path === '/order/dispute' && $method === 'POST') {
    (new HomeController())->submitDispute();
} elseif ($path === '/api/v1/orders' && $method === 'POST') {
    (new HomeController())->apiCreateOrder();
} elseif ($method === 'GET' && preg_match('#^/go/([a-zA-Z0-9_-]+)$#', $path, $goMatch)) {
    (new HomeController())->goSlug($goMatch[1]);
} elseif ($path === '/hop' && $method === 'GET') {
    (new HomeController())->hop();
} elseif ($path === '/product' && $method === 'GET') {
    (new HomeController())->product((int)($_GET['id'] ?? 0));
} elseif ($path === '/product/review' && $method === 'POST') {
    (new HomeController())->addReview();
} elseif ($path === '/order' && $method === 'POST') {
    (new HomeController())->placeOrder();
} elseif ($path === '/pay/checkout' && $method === 'GET') {
    (new HomeController())->payCheckout();
} elseif ($path === '/pay/confirm' && $method === 'POST') {
    (new HomeController())->payConfirm();
} elseif ($path === '/order/receipt' && $method === 'GET') {
    (new HomeController())->orderReceipt();
} elseif ($method === 'GET' && preg_match('#^/download/([a-f0-9]+)$#i', $path, $dlMatch)) {
    (new HomeController())->downloadDigital($dlMatch[1]);
} elseif ($path === '/api/webhook/payment' && $method === 'POST') {
    (new HomeController())->paymentWebhook();
} elseif ($path === '/login' && $method === 'GET') {
    (new AuthController())->loginForm();
} elseif ($path === '/login' && $method === 'POST') {
    (new AuthController())->login();
} elseif ($path === '/register' && $method === 'GET') {
    (new AuthController())->registerForm();
} elseif ($path === '/register' && $method === 'POST') {
    (new AuthController())->register();
} elseif ($path === '/forgot-password' && $method === 'GET') {
    (new AuthController())->forgotPasswordForm();
} elseif ($path === '/forgot-password' && $method === 'POST') {
    (new AuthController())->resetPassword();
} elseif ($path === '/profile' && $method === 'GET') {
    (new AccountController())->profile();
} elseif ($path === '/settings' && $method === 'GET') {
    (new AccountController())->profile();
} elseif ($path === '/profile/update' && $method === 'POST') {
    (new AccountController())->updateProfile();
} elseif ($path === '/profile/password' && $method === 'POST') {
    (new AccountController())->changePassword();
} elseif ($path === '/my-orders' && $method === 'GET') {
    (new AccountController())->myOrders();
} elseif ($path === '/watchlist' && $method === 'GET') {
    (new AccountController())->watchlist();
} elseif ($path === '/watchlist/toggle' && $method === 'POST') {
    (new AccountController())->toggleWatchlist();
} elseif ($path === '/support' && $method === 'GET') {
    (new AccountController())->support();
} elseif ($path === '/support/create' && $method === 'POST') {
    (new AccountController())->createTicket();
} elseif ($path === '/export/csv' && $method === 'GET') {
    (new AccountController())->exportCsv();
} elseif ($path === '/logout') {
    (new AuthController())->logout();
} elseif ($path === '/affiliate' && $method === 'GET') {
    (new AffiliateController())->dashboard();
} elseif ($path === '/affiliate/short-link' && $method === 'POST') {
    (new AffiliateController())->createShortLink();
} elseif ($path === '/affiliate/payout' && $method === 'POST') {
    (new AffiliateController())->requestPayout();
} elseif ($path === '/merchant' && $method === 'GET') {
    (new MerchantController())->dashboard();
} elseif ($path === '/merchant/product' && $method === 'POST') {
    (new MerchantController())->createProduct();
} elseif ($path === '/merchant/product/edit' && $method === 'GET') {
    (new MerchantController())->editProductForm();
} elseif ($path === '/merchant/product/edit' && $method === 'POST') {
    (new MerchantController())->updateProduct();
} elseif ($path === '/merchant/product/toggle' && $method === 'POST') {
    (new MerchantController())->toggleProduct();
} elseif ($path === '/merchant/asset' && $method === 'POST') {
    (new MerchantController())->createPromoAsset();
} elseif ($path === '/merchant/subscription/renew' && $method === 'POST') {
    (new MerchantController())->renewSubscription();
} elseif ($path === '/merchant/abandoned/remind' && $method === 'POST') {
    (new MerchantController())->remindAbandonedCart();
} elseif ($path === '/merchant/order/complete' && $method === 'POST') {
    (new MerchantController())->completeOrder();
} elseif ($path === '/merchant/order/cancel' && $method === 'POST') {
    (new MerchantController())->cancelOrder();
} elseif ($path === '/merchant/payout' && $method === 'POST') {
    (new MerchantController())->requestPayout();
} elseif ($path === '/admin' && $method === 'GET') {
    (new AdminController())->dashboard();
} elseif ($path === '/admin/payout' && $method === 'POST') {
    (new AdminController())->processPayout();
} elseif ($path === '/admin/fee' && $method === 'POST') {
    (new AdminController())->updateFee();
} elseif ($path === '/admin/bonus-pool' && $method === 'POST') {
    (new AdminController())->updateBonusPool();
} elseif ($path === '/admin/notifications-webhook' && $method === 'POST') {
    (new AdminController())->updateNotificationWebhook();
} elseif ($path === '/admin/gateway-config' && $method === 'POST') {
    (new AdminController())->updateGatewayConfig();
} elseif ($path === '/admin/dispute' && $method === 'POST') {
    (new AdminController())->resolveDispute();
} elseif ($path === '/admin/distribute-bonus' && $method === 'POST') {
    (new AdminController())->distributeBonusPool();
} elseif ($path === '/admin/user/toggle-active' && $method === 'POST') {
    (new AdminController())->toggleUserActive();
} elseif ($path === '/admin/user/toggle-verified' && $method === 'POST') {
    (new AdminController())->toggleUserVerified();
} elseif ($path === '/admin/ticket/reply' && $method === 'POST') {
    (new AdminController())->replyTicket();
} elseif ($path === '/admin/tier2' && $method === 'POST') {
    (new AdminController())->updateTier2();
} elseif ($path === '/admin/wallet/adjust' && $method === 'POST') {
    (new AdminController())->adjustWallet();
} elseif ($path === '/admin/product/toggle' && $method === 'POST') {
    (new AdminController())->toggleProductActive();
} elseif ($path === '/admin/order/complete' && $method === 'POST') {
    (new AdminController())->completeOrder();
} elseif ($path === '/admin/order/cancel' && $method === 'POST') {
    (new AdminController())->cancelOrder();
} elseif ($path === '/admin/site-domain' && $method === 'POST') {
    (new AdminController())->updateSiteDomain();
} elseif ($path === '/admin/pages/save' && $method === 'POST') {
    (new AdminController())->savePage();
} elseif ($path === '/admin/pages/delete' && $method === 'POST') {
    (new AdminController())->deletePage();
} elseif ($method === 'GET' && preg_match('#^/([a-zA-Z0-9_-]+)$#', $path, $topPgMatch)) {
    if (!(new HomeController())->page($topPgMatch[1])) {
        http_response_code(404);
        View::render('error', ['title' => '404', 'message' => 'Ukurasa haujapatikana.']);
    }
} else {
    http_response_code(404);
    View::render('error', ['title' => '404', 'message' => 'Ukurasa haujapatikana.']);
}
