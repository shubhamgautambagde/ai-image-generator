<?php
abstract class Controller
{
    protected function view(string $template, array $data = [], string $layout = 'public'): void
    {
        View::render($template, $data + ['flash' => Flash::all()], $layout);
    }

    protected function redirectBack(string $default = '/'): void
    {
        Response::redirect($_SERVER['HTTP_REFERER'] ?? $default);
    }

    protected function userId(): int
    {
        return Auth::id() ?? 0;
    }

    protected function oldInput(array $only = []): array
    {
        $old = $_SESSION['_old'] ?? [];
        if ($only) {
            return array_intersect_key($old, array_flip($only));
        }
        return $old;
    }

    protected function keepOld(array $input): void
    {
        $_SESSION['_old'] = $input;
    }

    protected function flushOld(): void
    {
        unset($_SESSION['_old']);
    }
}
