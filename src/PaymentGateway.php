<?php

namespace App;

class PaymentGateway
{
    public static function supportedMethods(): array
    {
        return [
            'mpesa' => 'M-Pesa (Lipa Papo Hapo)',
            'tigopesa' => 'Tigo Pesa / Mixx by Yas',
            'airtelmoney' => 'Airtel Money',
            'azampay' => 'AzamPay / Card Checkout',
            'cod' => 'Lipia Ukipokea (Cash on Delivery)',
        ];
    }

    public static function initiateCheckout(array $order): array
    {
        $method = (string)($order['payment_method'] ?? 'cod');
        if ($method === 'cod') {
            return [
                'mode' => 'cod',
                'gateway_ref' => '',
                'redirect_url' => '/order/receipt?code=' . urlencode((string)$order['order_code']),
            ];
        }

        $ref = strtoupper($method) . '-' . strtoupper(bin2hex(random_bytes(4)));
        return [
            'mode' => 'instant',
            'gateway_ref' => $ref,
            'redirect_url' => '/pay/checkout?code=' . urlencode((string)$order['order_code']) . '&ref=' . urlencode($ref),
        ];
    }

    public static function verifyWebhookSignature(string $payload, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expected, $signature);
    }
}
