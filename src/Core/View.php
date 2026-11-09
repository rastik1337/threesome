<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Šablonovací komponenta aplikace (View Component).
 *
 * Poskytuje dvoufázové vykreslování šablon (Two-Step View Pattern).
 * V první fázi zachytí výstup dílčí šablony do výstupní vyrovnávací paměti (Output Buffer),
 * ve druhé fázi vloží vygenerovaný obsah ($content) do hlavního obalového rozvržení layout.php.
 */
class View
{
    /**
     * Vykreslí šablonu v rámci hlavního layoutu.
     *
     * @param string $template Název souboru šablony v adresáři Views/ (bez přípony .php)
     * @param array<string, mixed> $data Proměnné předávané do šablony
     */
    public static function render(string $template, array $data = []): void
    {
        $data['user'] = $data['user'] ?? ($_SESSION['user'] ?? null);
        $data['notifications'] = $data['notifications'] ?? null;
        $data['csrf_token'] = $data['csrf_token'] ?? Csrf::getToken();
        $data['csrf_field'] = $data['csrf_field'] ?? Csrf::getFormField();
        extract($data);

        $templateFile = __DIR__ . '/../Views/' . $template . '.php';

        if (!file_exists($templateFile)) {
            echo "Error: Template {$template} was not found.";
            return;
        }
        ob_start();
        require $templateFile;
        $content = ob_get_clean();
        $layoutFile = __DIR__ . '/../Views/layout.php';
        if (file_exists($layoutFile)) {
            require $layoutFile;
        } else {
            echo $content;
        }
    }
}
