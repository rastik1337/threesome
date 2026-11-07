<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Výčet uživatelských rolí v systému pro řízení přístupu (RBAC).
 *
 * Odpovídá vlastnímu výčtovému typu user_role v PostgreSQL databázi.
 */
enum Role: string
{
    case User = "user";
    case Admin = "admin";

    /**
     * Vrátí český název role pro zobrazení v uživatelském rozhraní.
     *
     * @return string Český název role
     */
    public function translate(): string
    {
        return match ($this) {
            self::User => "Uživatel",
            self::Admin => "Správce",
        };
    }
}
