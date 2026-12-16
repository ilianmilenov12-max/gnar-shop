<?php

namespace Core;

abstract class Controller
{
    /** Сегмент от URL-а: param(0) е първият сегмент след базата. */
    protected function param(int $index): string
    {
        $parts = explode('/', trim($_GET['get'] ?? '', '/'));
        return $parts[$index] ?? '';
    }

    protected function verifyCsrfOr(string $redirect): void
    {
        if (!Csrf::verify()) {
            $this->flash('Сесията е изтекла. Опитай отново.', 'error');
            Url::redirect($redirect);
        }
    }

    protected function flash(string $msg, string $type = 'success'): void
    {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function json($data): void
    {
        Output::set($data);
    }
}
