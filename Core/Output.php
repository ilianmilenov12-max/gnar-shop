<?php

namespace Core;

class Output
{
    public static function set($response)
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    }

    public static function error(int $status, string $message, array $details = []): void
    {
        http_response_code($status);
        self::set(['error' => ['code' => $status, 'message' => $message, 'details' => $details]]);
        exit;
    }
}
