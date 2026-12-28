<?php
declare(strict_types=1);

final class ViewRenderer
{
    public function render(string $view, array $data, string $layout = 'site'): void
    {
        if (!preg_match('/^[a-z0-9-]+$/D', $view)) {
            throw new InvalidArgumentException('Nom de vue invalide.');
        }

        $layouts = ['site' => 'site.php', 'admin' => 'admin.php'];
        if (!isset($layouts[$layout])) {
            throw new InvalidArgumentException('Mise en page invalide.');
        }

        $projectRoot = dirname(__DIR__, 2);
        $viewRoot = $projectRoot . '/app/Views';
        $viewPath = $viewRoot . '/pages/' . $view . '.php';
        if (!is_file($viewPath)) {
            throw new RuntimeException('Vue introuvable.');
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $viewPath;
            $content = (string) ob_get_clean();
        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }

        require $viewRoot . '/layouts/' . $layouts[$layout];
    }
}
