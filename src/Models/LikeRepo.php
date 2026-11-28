<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Repozitář pro správu lajků u příspěvků v databázi PostgreSQL.
 */
class LikeRepo
{
    /**
     * Zjistí, zda daný uživatel již lajkoval příspěvek.
     *
     * @param int $postId ID příspěvku
     * @param int $userId ID uživatele
     * @return bool True pokud uživatel příspěvek lajkoval, jinak false
     */
    public static function isLikedByUser(int $postId, int $userId): bool
    {
        $stmt = Database::getStatement(
            "SELECT 1 FROM post_likes WHERE post_id = :post_id AND user_id = :user_id",
            [
                'post_id' => $postId,
                'user_id' => $userId,
            ]
        );
        return $stmt->fetch() !== false;
    }

    /**
     * Vrátí celkový počet lajků pro daný příspěvek.
     *
     * @param int $postId ID příspěvku
     * @return int Počet lajků
     */
    public static function getLikesCount(int $postId): int
    {
        $stmt = Database::getStatement(
            "SELECT COUNT(*) AS cnt FROM post_likes WHERE post_id = :post_id",
            ['post_id' => $postId]
        );
        $res = $stmt->fetch();
        return (int) ($res['cnt'] ?? 0);
    }

    /**
     * Přepne stav lajku u příspěvku pro daného uživatele (přidá nebo odebere).
     *
     * @param int $postId ID příspěvku
     * @param int $userId ID uživatele
     * @return bool True pokud byl lajk nově přidán, false pokud byl odebrán
     */
    public static function toggleLike(int $postId, int $userId): bool
    {
        if (self::isLikedByUser($postId, $userId)) {
            Database::getStatement(
                "DELETE FROM post_likes WHERE post_id = :post_id AND user_id = :user_id",
                [
                    'post_id' => $postId,
                    'user_id' => $userId,
                ]
            );
            return false;
        }

        Database::getStatement(
            "INSERT INTO post_likes (post_id, user_id) VALUES (:post_id, :user_id) ON CONFLICT DO NOTHING",
            [
                'post_id' => $postId,
                'user_id' => $userId,
            ]
        );
        return true;
    }
}
