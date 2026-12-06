<?php

namespace App;

use PDO;

class Notifier
{
    public static function send(PDO $pdo, string $channel, string $recipient, string $subject, string $message): void
    {
        $channel = in_array($channel, ['whatsapp', 'sms', 'email'], true) ? $channel : 'whatsapp';
        $status = 'sent';

        $webhookUrl = (string)($pdo->query("SELECT value FROM settings WHERE key = 'notification_webhook_url'")->fetchColumn() ?: '');
        if ($webhookUrl !== '' && filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => json_encode([
                        'channel' => $channel,
                        'recipient' => $recipient,
                        'subject' => $subject,
                        'message' => $message,
                    ]),
                    'timeout' => 3,
                ],
            ]);
            $res = @file_get_contents($webhookUrl, false, $ctx);
            $status = ($res !== false) ? 'sent' : 'failed';
        }

        $stmt = $pdo->prepare('INSERT INTO notifications_log (channel, recipient, subject, message, status, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$channel, $recipient, $subject, $message, $status, time()]);
    }

    public static function notifyOrderCreated(PDO $pdo, array $order, string $productTitle): void
    {
        $msg = "MdanduBank: Oda #{$order['order_code']} ya '{$productTitle}' (TZS " . number_format((float)$order['gross_amount']) . ") imepokelewa.";
        self::send($pdo, 'whatsapp', (string)$order['buyer_phone'], 'Oda Imepokelewa', $msg);

        $mPhone = (string)$pdo->query('SELECT phone FROM users WHERE id = ' . (int)$order['merchant_id'])->fetchColumn();
        if ($mPhone !== '') {
            self::send($pdo, 'sms', $mPhone, 'Oda Mpya', "Oda mpya #{$order['order_code']} kutoka kwa {$order['buyer_name']} ({$order['buyer_phone']}).");
        }
    }

    public static function notifyOrderCompleted(PDO $pdo, array $order): void
    {
        $extra = !empty($order['license_key']) ? " License Key: {$order['license_key']}." : '';
        self::send(
            $pdo,
            'whatsapp',
            (string)$order['buyer_phone'],
            'Malipo Yamethibitishwa',
            "Asante! Oda #{$order['order_code']} imekamilika.{$extra} Angalia risiti yako kwenye MdanduBank."
        );

        if (!empty($order['affiliate_id']) && (float)$order['commission_amount'] > 0) {
            $aPhone = (string)$pdo->query('SELECT phone FROM users WHERE id = ' . (int)$order['affiliate_id'])->fetchColumn();
            if ($aPhone !== '') {
                self::send(
                    $pdo,
                    'whatsapp',
                    $aPhone,
                    'Kamisheni Imeingia!',
                    "Hongera! Umeingiza kamisheni ya TZS " . number_format((float)$order['commission_amount']) . " kutoka oda #{$order['order_code']}."
                );
            }
        }
    }

    public static function notifyPayoutProcessed(PDO $pdo, int $userId, float $amount, string $action): void
    {
        $phone = (string)$pdo->query('SELECT phone FROM users WHERE id = ' . $userId)->fetchColumn();
        if ($phone === '') {
            return;
        }
        $msg = $action === 'paid'
            ? 'Malipo yako ya TZS ' . number_format($amount) . ' yametumwa kikamilifu.'
            : 'Ombi lako la kutoa TZS ' . number_format($amount) . ' limekataliwa na salio limerudishwa.';
        self::send($pdo, 'sms', $phone, 'Taarifa ya Malipo', $msg);
    }
}
