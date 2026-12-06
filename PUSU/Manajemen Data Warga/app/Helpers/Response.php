<?php

namespace App\Helpers;

class Response
{
    /**
     * Send JSON Response and terminate script
     */
    public static function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Send JSON Error response
     */
    public static function error(string $message, int $statusCode = 400, array $extra = []): void
    {
        self::json(array_merge([
            'status'  => false,
            'message' => $message,
        ], $extra), $statusCode);
    }

    /**
     * Send JSON Success response
     */
    public static function success(string $message = 'Success', array $extra = []): void
    {
        self::json(array_merge([
            'status'  => true,
            'message' => $message,
        ], $extra), 200);
    }
}
