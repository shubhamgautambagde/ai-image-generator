<?php
/**
 * Server-rendered template renderer. Templates live in app/Views and receive $data
 * extracted; $this->e()/h() escaping helpers available via functions.php.
 */
class View
{
    public static function render(string $template, array $data = [], string $layout = 'public'): string
    {
        $viewsDir = dirname(__DIR__) . '/Views';
        $file = $viewsDir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View missing: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();
        if ($layout === '') {
            echo $content;
            return '';
        }
        $layoutFile = $viewsDir . '/layouts/' . $layout . '.php';
        ob_start();
        require $layoutFile;
        $html = ob_get_clean();
        echo str_replace('{{CONTENT}}', $content, $html);
        return '';
    }

    public static function make(string $template, array $data = []): string
    {
        $viewsDir = dirname(__DIR__) . '/Views';
        $file = $viewsDir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View missing: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string)ob_get_clean();
    }
}
