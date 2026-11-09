<?php

declare(strict_types=1);

namespace App\Core;

/**
 * CSRF ochrana s generováním tokenu a konstantně časovým ověřením.
 */
class Csrf
{
    /** @var string Klíč pro uložení CSRF tokenu v superglobálním poli $_SESSION */
    public const SESSION_KEY = 'csrf_token';

    /** @var string Výchozí název skrytého formulářového pole pro CSRF token */
    public const FORM_FIELD_NAME = 'csrf_token';

    /** @var string Název HTTP hlavičky pro předávání CSRF tokenu v asynchronních požadavcích (AJAX) */
    public const HEADER_NAME = 'X-CSRF-Token';

    /**
     * Zajistí, že session běží před přístupem k superglobální proměnné $_SESSION.
     */
    private static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Vrátí aktuální CSRF token ze session.
     * Pokud token ještě neexistuje nebo není validní řetězec, lazy-inicializací vygeneruje nový
     * kryptograficky bezpečný náhodný 32bajtový token (64 hex znaků).
     *
     * @return string 64místný hexadecimální CSRF token
     */
    public static function getToken(): string
    {
        self::ensureSession();

        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Bezpodmínečně vygeneruje nový CSRF token a přepíše hodnotu v session (rotace tokenu).
     *
     * @return string Nový 64místný hexadecimální CSRF token
     */
    public static function regenerateToken(): string
    {
        self::ensureSession();

        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Ověří platnost zaslaného CSRF tokenu vůči hodnotě uložené v session.
     * Využívá funkci hash_equals() pro časově invariantní porovnání zamezující útokům postranním kanálem (timing attacks).
     *
     * @param string|null $token Token získaný z požadavku (POST parametr nebo HTTP hlavička)
     * @return bool True pokud token přesně odpovídá uložené hodnotě, jinak false
     */
    public static function validate(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        self::ensureSession();

        $sessionToken = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        // Časově invariantní porovnání odolné proti analýze doby odezvy
        return hash_equals($sessionToken, $token);
    }

    /**
     * Vygeneruje bezpečně escapovaný skrytý HTML input prvek obsahující aktuální CSRF token.
     *
     * @return string HTML kód skrytého vstupního pole formuláře
     */
    public static function getFormField(): string
    {
        $token = htmlspecialchars(self::getToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="' . self::FORM_FIELD_NAME . '" value="' . $token . '">';
    }
}
