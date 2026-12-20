<?php

declare(strict_types=1);

namespace App\Controllers\Api;

/**
 * ApiController
 *
 * Base controller for all versioned REST API endpoints.
 * Provides standardized JSON response emitters and security headers.
 */
abstract class ApiController
{
    /**
     * Emit a standardized JSON success response.
     *
     * @param array<string, mixed>|list<mixed> $data
     * @param int $statusCode
     * @param array<string, string> $headers
     * @return never
     */
    protected function json(mixed $data, int $statusCode = 200, array $headers = []): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');

        foreach ($headers as $k => $v) {
            header("{$k}: {$v}");
        }

        echo json_encode([
            'success'     => ($statusCode >= 200 && $statusCode < 300),
            'status_code' => $statusCode,
            'timestamp'   => time(),
            'data'        => $data,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit(0);
    }

    /**
     * Emit a standardized JSON error response.
     *
     * @param int $statusCode
     * @param string $errorCode
     * @param string $message
     * @param array<string, mixed> $details
     * @param array<string, string> $headers
     * @return never
     */
    protected function error(
        int $statusCode,
        string $errorCode,
        string $message,
        array $details = [],
        array $headers = []
    ): never {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');

        foreach ($headers as $k => $v) {
            header("{$k}: {$v}");
        }

        $payload = [
            'error'       => true,
            'code'        => $errorCode,
            'message'     => $message,
            'status_code' => $statusCode,
            'timestamp'   => time(),
        ];

        if (!empty($details)) {
            $payload['details'] = $details;
        }

        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit(0);
    }
}
