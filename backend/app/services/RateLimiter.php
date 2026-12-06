<?php

declare(strict_types=1);

namespace app\services;

use core\Application;

/**
 * DB-backed fixed-window rate limiter for sensitive API operations.
 * The API is stateless (bearer tokens), so counters live in a table.
 */
class RateLimiter
{
    private static bool $ready = false;

    public static function tooMany(string $bucket, int $maxAttempts, int $windowSeconds, ?string $subject = null): bool
    {
        $pdo = Application::$app->db->pdo;
        self::ensureTable($pdo);

        $key = self::key($bucket, $subject);
        $expires = date('Y-m-d H:i:s', time() + $windowSeconds);

        $stmt = $pdo->prepare('SELECT id, attempts, expires_at FROM rate_limits WHERE bucket_key = :k LIMIT 1');
        $stmt->execute([':k' => $key]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->prepare('INSERT INTO rate_limits (bucket_key, attempts, expires_at) VALUES (:k, 1, :e)')
                ->execute([':k' => $key, ':e' => $expires]);
            return false;
        }

        if (strtotime((string) $row['expires_at']) <= time()) {
            $pdo->prepare('UPDATE rate_limits SET attempts = 1, expires_at = :e WHERE id = :id')
                ->execute([':e' => $expires, ':id' => $row['id']]);
            return false;
        }

        $attempts = (int) $row['attempts'] + 1;
        $pdo->prepare('UPDATE rate_limits SET attempts = :a WHERE id = :id')
            ->execute([':a' => $attempts, ':id' => $row['id']]);

        return $attempts > $maxAttempts;
    }

    public static function clear(string $bucket, ?string $subject = null): void
    {
        $pdo = Application::$app->db->pdo;
        self::ensureTable($pdo);

        $pdo->prepare('DELETE FROM rate_limits WHERE bucket_key = :k')
            ->execute([':k' => self::key($bucket, $subject)]);
    }

    public static function retryAfter(string $bucket, ?string $subject = null): int
    {
        $pdo = Application::$app->db->pdo;
        self::ensureTable($pdo);

        $stmt = $pdo->prepare('SELECT expires_at FROM rate_limits WHERE bucket_key = :k LIMIT 1');
        $stmt->execute([':k' => self::key($bucket, $subject)]);
        $expires = $stmt->fetchColumn();

        return $expires ? max(0, strtotime((string) $expires) - time()) : 0;
    }

    private static function key(string $bucket, ?string $subject): string
    {
        $subject = $subject ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return substr($bucket . ':' . $subject, 0, 190);
    }

    private static function ensureTable(\PDO $pdo): void
    {
        if (self::$ready) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS rate_limits (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                bucket_key VARCHAR(191) NOT NULL,
                attempts INTEGER NOT NULL DEFAULT 0,
                expires_at DATETIME NOT NULL,
                UNIQUE KEY uq_rate_bucket (bucket_key)
            )'
        );

        self::$ready = true;
    }
}
