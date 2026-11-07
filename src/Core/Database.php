<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Databázový adaptér pro správu připojení k PostgreSQL přes PDO (Singleton Pattern).
 *
 * Zajišťuje bezpečné spojení s databází, automatickou konfiguraci pro vyhazování
 * výjimek PDOException, asociativní fetch režim a striktní zákaz emulace prepared
 * statements (PDO::ATTR_EMULATE_PREPARES => false), což garantuje nativní ochranu
 * proti SQL injection na úrovni databázového serveru PostgreSQL.
 */
class Database
{
    /** @var PDO|null Jediná sdílená instance připojení k databázi */
    private static ?PDO $instance = null;

    /**
     * Vrátí existující instanci PDO připojení, nebo inicializuje nové spojení (Singleton).
     *
     * @return PDO Aktivní připojení k databázi
     * @throws RuntimeException Pokud chybí povinné proměnné prostředí
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $requiredVars = ['DB_PASSWORD'];
            foreach ($requiredVars as $var) {
                if (getenv($var) === false || getenv($var) === '') {
                    throw new RuntimeException("Missing required environment variable: {$var}");
                }
            }

            $dbHost = getenv('DB_HOST') ?: 'db';
            $dbName = getenv('DB_NAME') ?: 'postgres';
            $dbUser = getenv('DB_USER') ?: 'postgres';
            $dbPassword = getenv('DB_PASSWORD');
            $dsn = "pgsql:host={$dbHost};port=5432;dbname={$dbName}";
            // - Vyhazování výjimek při chybách
            // - Výchozí vracení řádků jako asociativní pole
            // - Vypnutí emulace prepared statements pro garanci nativní parametrizace v Postgresu
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            self::$instance = new PDO($dsn, $dbUser, $dbPassword, $options);
        }

        return self::$instance;
    }

    /**
     * Připraví a vykoná parametrizovaný SQL dotaz (Prepared Statement) a vrátí PDOStatement.
     * Chrání veškeré databázové operace proti injektáži škodlivého SQL kódu.
     *
     * @param string $query SQL dotaz s pozičními či pojmenovanými parametry (:param)
     * @param array<string|int, mixed> $params Hodnoty parametrů k navázání
     * @return PDOStatement Provedený příkaz připravený k načtení výsledků
     */
    public static function getStatement(string $query, array $params = []): PDOStatement
    {
        $con = self::getConnection();
        $stmt = $con->prepare($query);
        $stmt->execute($params);
        $stmt->setFetchMode(PDO::FETCH_ASSOC);
        return $stmt;
    }

    /**
     * Otestuje dostupnost a funkčnost databázového připojení provedením jednoduchého dotazu.
     *
     * @return bool True, pokud je databáze dostupná a odpovídá, jinak false
     */
    public static function testConnection(): bool
    {
        try {
            self::getConnection()->query('SELECT 1');
            return true;
        } catch (PDOException $_e) {
            return false;
        }
    }
}
