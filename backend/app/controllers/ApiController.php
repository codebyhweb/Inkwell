<?php

declare(strict_types=1);

namespace app\controllers;

use core\Controller;

/**
 * Base controller for all JSON API responses.
 *
 * Provides a consistent { success, message, data } envelope so the
 * React Native app can rely on a predictable response shape.
 */
class ApiController extends Controller
{
    /**
     * Read the raw JSON request body (unsanitized).
     * The app always sends `Content-Type: application/json`.
     */
    protected function input(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '', true);
        return is_array($data) ? $data : [];
    }

    /**
     * Send a JSON response and terminate.
     */
    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Success envelope.
     */
    protected function ok(array $data = [], string $message = 'OK'): never
    {
        $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * Error envelope.
     */
    protected function fail(string $message, int $status = 400, array $data = []): never
    {
        $this->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
