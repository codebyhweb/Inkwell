<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

/**
 * Sends account emails (verification, password reset).
 *
 * Driver selection comes from MAIL_DRIVER:
 *   - "log"  → writes the email to storage/logs/mail.log (default in local dev)
 *   - "smtp" → real delivery through the framework Mailer
 *
 * Delivery failure never blocks the account flow: the token is already
 * persisted, so the caller can retry / resend.
 */
class NotificationMailer
{
    public static function accountLink(string $to, string $name, string $kind, string $token): bool
    {
        if ($kind === 'verify') {
            $subject = 'Verify your Inkwell email';
            $title = 'Verify your email address';
            $content = "Hi {$name}, confirm your email so we can secure your Inkwell account.";
            $actionText = 'Verify email';
        } else {
            $subject = 'Reset your Inkwell password';
            $title = 'Reset your password';
            $content = "Hi {$name}, we received a request to reset your Inkwell password. This link expires in one hour.";
            $actionText = 'Reset password';
        }

        $actionUrl = url('account/' . $kind . '?token=' . $token);

        return self::send($to, $subject, $title, $content, $actionText, $actionUrl, ['kind' => $kind, 'token' => $token]);
    }

    public static function send(
        string $to,
        string $subject,
        string $title,
        string $content,
        string $actionText = '',
        string $actionUrl = '',
        array $context = []
    ): bool {
        $driver = strtolower((string) env('MAIL_DRIVER', 'log'));

        if ($driver === 'smtp') {
            try {
                return (bool) Application::$app->mailer->sendBranded(
                    $to,
                    $subject,
                    $title,
                    $content,
                    $actionText,
                    $actionUrl
                );
            } catch (\Throwable $e) {
                error_log('NotificationMailer: ' . $e->getMessage());
                self::writeLog($to, $subject, $title, $content, $actionText, $actionUrl, 'smtp-failed: ' . $e->getMessage());
                return false;
            }
        }

        return self::writeLog($to, $subject, $title, $content, $actionText, $actionUrl, 'logged', $context);
    }

    private static function writeLog(
        string $to,
        string $subject,
        string $title,
        string $content,
        string $actionText,
        string $actionUrl,
        string $status,
        array $context = []
    ): bool {
        $dir = Application::$ROOT_DIR . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $lines = [
            str_repeat('=', 70),
            '[' . date('Y-m-d H:i:s') . '] to=' . $to . ' status=' . $status,
            'Subject: ' . $subject,
            'Title:   ' . $title,
            'Body:    ' . $content,
        ];

        if ($actionUrl !== '') {
            $lines[] = 'Action:  ' . $actionText . ' → ' . $actionUrl;
        }

        foreach ($context as $key => $value) {
            $lines[] = ucfirst($key) . ': ' . $value;
        }

        return (bool) @file_put_contents(
            $dir . '/mail.log',
            implode(PHP_EOL, $lines) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
