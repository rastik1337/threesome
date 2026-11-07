<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Výčet reprezentující pohlaví uživatele.
 *
 * Odpovídá vlastnímu výčtovému typu user_gender v PostgreSQL databázi.
 */
enum Gender: string
{
    case Male = "male";
    case Female = "female";
    case Other = "other";

    /**
     * Vrátí český překlad hodnoty pohlaví pro zobrazení v uživatelském rozhraní.
     *
     * @return string Český název pohlaví
     */
    public function translate(): string
    {
        return match ($this) {
            self::Male => "Muž",
            self::Female => "Žena",
            self::Other => "Jiné",
        };
    }
}
