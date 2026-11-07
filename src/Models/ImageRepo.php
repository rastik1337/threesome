<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use DateTime;

/**
 * Repozitář pro manipulaci s fotografiemi v databázi PostgreSQL.
 *
 * Poskytuje metody pro vkládání nových snímků, výběr s vazbou na autora,
 * vyhledání podle ID a mazání záznamů. Všechny operace využívají parametrizované
 * SQL dotazy bránící útokům typu SQL Injection.
 */
class ImageRepo
{
    /**
     * Vloží nový záznam o fotografii do tabulky images.
     *
     * @param int $userId ID uživatele (autora)
     * @param string $filePath Relativní cesta k souboru fotografie
     * @param string|null $description Volitelný popisek fotografie
     */
    public static function create(int $userId, string $filePath, ?string $description = null): void
    {
        Database::getStatement(
            "INSERT INTO images (user_id, file_path, description) VALUES (:user_id, :file_path, :description)",
            [
                'user_id' => $userId,
                'file_path' => $filePath,
                'description' => $description,
            ]
        );
    }

    /**
     * Načte všechny fotografie v galerii seřazené od nejnovějších včetně údajů o autorovi.
     *
     * @return Image[] Pole entit Image
     */
    public static function getAllWithAuthor(): array
    {
        $rows = Database::getStatement(
            "SELECT i.*, u.login AS author_login, u.avatar_path AS author_avatar
             FROM images i
             JOIN users u ON i.user_id = u.user_id
             ORDER BY i.created_at DESC"
        )->fetchAll();

        $images = [];
        foreach ($rows as $row) {
            $images[] = new Image(
                image_id: intval($row['image_id']),
                user_id: intval($row['user_id']),
                file_path: $row['file_path'],
                description: $row['description'],
                created_at: new DateTime($row['created_at']),
                author_login: $row['author_login'] ?? null,
                author_avatar: $row['author_avatar'] ?? null
            );
        }

        return $images;
    }

    /**
     * Vyhledá fotografii podle jejího primárního klíče.
     *
     * @param int $id ID fotografie
     * @return Image|null Nalezená entita Image nebo null
     */
    public static function getById(int $id): ?Image
    {
        $row = Database::getStatement(
            "SELECT i.*, u.login AS author_login, u.avatar_path AS author_avatar
             FROM images i
             JOIN users u ON i.user_id = u.user_id
             WHERE i.image_id = :id",
            ['id' => $id]
        )->fetch();

        if (!$row) {
            return null;
        }

        return new Image(
            image_id: intval($row['image_id']),
            user_id: intval($row['user_id']),
            file_path: $row['file_path'],
            description: $row['description'],
            created_at: new DateTime($row['created_at']),
            author_login: $row['author_login'] ?? null,
            author_avatar: $row['author_avatar'] ?? null
        );
    }

    /**
     * Smaže záznam fotografie z databáze podle ID.
     *
     * @param int $id ID mazané fotografie
     * @return bool Vždy true při úspěšném provedení
     */
    public static function delete(int $id): bool
    {
        Database::getStatement("DELETE FROM images WHERE image_id = :id", ['id' => $id]);
        return true;
    }
}
