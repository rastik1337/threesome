<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Směrovač HTTP požadavků (Front Controller Router).
 *
 * Umožňuje registraci aplikačních tras pro metody HTTP GET a POST, normalizuje příchozí
 * URI požadavku (odstranění koncových lomítek) a deleguje řízení na příslušnou
 * akci specifikovaného kontroleru. V případě neexistující trasy vrací chybovou
 * stránku 404 Not Found.
 */
class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> Mapa zaregistrovaných tras */
    private static array $routes = [];

    /**
     * Zaregistruje obslužnou metodu kontroleru pro metodu HTTP GET.
     *
     * @param string $path Cesta URL (např. '/profile')
     * @param array{0: class-string, 1: string} $handler Dvojice [TridaKontroleru::class, 'nazevMetody']
     */
    public static function get(string $path, array $handler): void
    {
        self::$routes['GET'][$path] = $handler;
    }

    /**
     * Zaregistruje obslužnou metodu kontroleru pro metodu HTTP POST.
     *
     * @param string $path Cesta URL (např. '/gallery/upload')
     * @param array{0: class-string, 1: string} $handler Dvojice [TridaKontroleru::class, 'nazevMetody']
     */
    public static function post(string $path, array $handler): void
    {
        self::$routes['POST'][$path] = $handler;
    }

    /**
     * Vyhodnotí aktuální příchozí HTTP požadavek a předá řízení příslušnému kontroleru.
     *
     * Provede normalizaci URL cesty, vyhledání v mapě tras, kontrolu existence třídy a metody,
     * a vyvolá odpovídající akci. Pokud trasa neexistuje, nastaví kód HTTP 404 a zobrazí chybovou stránku.
     */
    public static function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($uri !== '/' && str_ends_with($uri, '/')) {
            $uri = rtrim($uri, '/');
        }
        $handler = self::$routes[$method][$uri] ?? null;
        if ($handler === null) {
            http_response_code(404);
            View::render('404', ['title' => 'Page Not Found']);
            return;
        }

        [$controllerClass, $action] = $handler;
        if (!class_exists($controllerClass) || !method_exists($controllerClass, $action)) {
            http_response_code(500);
            echo "Error: Controller {$controllerClass} or action {$action} does not exist.";
            return;
        }

        // Vytvoření instance kontroleru a vyvolání obslužné metody
        $controller = new $controllerClass();
        $controller->$action();
    }
}
