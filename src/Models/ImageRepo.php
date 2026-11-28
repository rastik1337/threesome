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
     * Zajistí přítomnost potřebných tabulek a sloupců v databázi pro příspěvky s více fotografiemi,
     * post_id u komentářů a tabulku lajků příspěvků.
     */
    public static function ensureTables(): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        try {
            Database::getStatement("CREATE TABLE IF NOT EXISTS posts (
                post_id SERIAL PRIMARY KEY,
                user_id INT REFERENCES users(user_id) ON DELETE CASCADE,
                description TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            Database::getStatement("ALTER TABLE images ADD COLUMN IF NOT EXISTS post_id INT REFERENCES posts(post_id) ON DELETE CASCADE");
            Database::getStatement("ALTER TABLE comments ADD COLUMN IF NOT EXISTS post_id INT REFERENCES posts(post_id) ON DELETE CASCADE");
            Database::getStatement("ALTER TABLE comments ALTER COLUMN image_id DROP NOT NULL");
            Database::getStatement("CREATE TABLE IF NOT EXISTS post_likes (
                post_id INT NOT NULL REFERENCES posts(post_id) ON DELETE CASCADE,
                user_id INT NOT NULL REFERENCES users(user_id) ON DELETE CASCADE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (post_id, user_id)
            )");
            $ensured = true;
        } catch (\Throwable) {
        }
    }

    /**
     * Vloží nový záznam o fotografii do tabulky images.
     *
     * @param int $userId ID uživatele (autora)
     * @param string $filePath Relativní cesta k souboru fotografie
     * @param string|null $description Volitelný popisek fotografie
     */
    public static function create(int $userId, string $filePath, ?string $description = null): void
    {
        self::ensureTables();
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
     * Vytvoří nový příspěvek s jednou nebo více fotografiemi.
     *
     * @param int $userId ID uživatele (autora)
     * @param string[] $filePaths Seznam relativních cest k fotografiím
     * @param string|null $description Volitelný popisek příspěvku
     * @return int ID nově vytvořeného příspěvku
     */
    public static function createPostWithImages(int $userId, array $filePaths, ?string $description = null): int
    {
        self::ensureTables();
        $stmt = Database::getStatement(
            "INSERT INTO posts (user_id, description) VALUES (:user_id, :description) RETURNING post_id",
            [
                'user_id' => $userId,
                'description' => $description,
            ]
        );
        $row = $stmt->fetch();
        $postId = (int) $row['post_id'];

        foreach ($filePaths as $path) {
            Database::getStatement(
                "INSERT INTO images (post_id, user_id, file_path, description) VALUES (:post_id, :user_id, :file_path, :description)",
                [
                    'post_id' => $postId,
                    'user_id' => $userId,
                    'file_path' => $path,
                    'description' => $description,
                ]
            );
        }

        return $postId;
    }

    /**
     * Načte všechny fotografie/příspěvky v galerii seřazené od nejnovějších včetně údajů o autorovi,
     * počtu lajků a informaci o tom, zda aktuální uživatel příspěvek lajkoval.
     * Více fotografií patřících ke stejnému příspěvku je sdruženo.
     *
     * @param int|null $currentUserId Volitelné ID přihlášeného uživatele (výchozí: ze session)
     * @return Image[] Pole entit Image
     */
    public static function getAllWithAuthor(?int $currentUserId = null): array
    {
        self::ensureTables();

        if ($currentUserId === null && isset($_SESSION['user']['id'])) {
            $currentUserId = (int) $_SESSION['user']['id'];
        }

        $params = [];
        if ($currentUserId !== null) {
            $isLikedSql = "EXISTS(SELECT 1 FROM post_likes pl2 WHERE pl2.post_id = i.post_id AND pl2.user_id = :uid) AS is_liked";
            $params['uid'] = $currentUserId;
        } else {
            $isLikedSql = "FALSE AS is_liked";
        }
        $rows = Database::getStatement(
            "SELECT 
                i.image_id,
                i.file_path,
                i.post_id,
                COALESCE(p.user_id, i.user_id) AS user_id,
                COALESCE(p.description, i.description) AS description,
                COALESCE(p.created_at, i.created_at) AS created_at,
                u.login AS author_login,
                u.avatar_path AS author_avatar,
                COALESCE((SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = i.post_id), 0) AS likes_count,
                {$isLikedSql}
             FROM images i
             LEFT JOIN posts p ON i.post_id = p.post_id
             JOIN users u ON COALESCE(p.user_id, i.user_id) = u.user_id
             ORDER BY COALESCE(p.created_at, i.created_at) DESC, i.image_id ASC",
            $params
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $groupKey = $row['post_id'] !== null ? 'post_' . $row['post_id'] : 'img_' . $row['image_id'];
            if (!isset($grouped[$groupKey])) {
                $isLiked = in_array($row['is_liked'], [true, 1, '1', 't', 'true'], true);
                $grouped[$groupKey] = [
                    'image_id' => (int) $row['image_id'],
                    'post_id' => $row['post_id'] !== null ? (int) $row['post_id'] : null,
                    'user_id' => (int) $row['user_id'],
                    'file_path' => $row['file_path'],
                    'description' => $row['description'],
                    'created_at' => new DateTime($row['created_at']),
                    'author_login' => $row['author_login'] ?? null,
                    'author_avatar' => $row['author_avatar'] ?? null,
                    'likes_count' => (int) ($row['likes_count'] ?? 0),
                    'is_liked' => $isLiked,
                    'images' => [],
                ];
            }
            $grouped[$groupKey]['images'][] = [
                'image_id' => (int) $row['image_id'],
                'file_path' => $row['file_path'],
            ];
        }

        $images = [];
        foreach ($grouped as $item) {
            $images[] = new Image(
                image_id: $item['image_id'],
                user_id: $item['user_id'],
                file_path: $item['file_path'],
                description: $item['description'],
                created_at: $item['created_at'],
                author_login: $item['author_login'],
                author_avatar: $item['author_avatar'],
                post_id: $item['post_id'],
                images: $item['images'],
                likes_count: $item['likes_count'],
                is_liked: $item['is_liked']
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
        self::ensureTables();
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

        $images = [['image_id' => (int) $row['image_id'], 'file_path' => $row['file_path']]];
        if (!empty($row['post_id'])) {
            $siblingRows = Database::getStatement(
                "SELECT image_id, file_path FROM images WHERE post_id = :post_id ORDER BY image_id ASC",
                ['post_id' => $row['post_id']]
            )->fetchAll();
            if (!empty($siblingRows)) {
                $images = [];
                foreach ($siblingRows as $sr) {
                    $images[] = ['image_id' => (int) $sr['image_id'], 'file_path' => $sr['file_path']];
                }
            }
        }

        return new Image(
            image_id: intval($row['image_id']),
            user_id: intval($row['user_id']),
            file_path: $row['file_path'],
            description: $row['description'],
            created_at: new DateTime($row['created_at']),
            author_login: $row['author_login'] ?? null,
            author_avatar: $row['author_avatar'] ?? null,
            post_id: !empty($row['post_id']) ? intval($row['post_id']) : null,
            images: $images
        );
    }

    /**
     * Vyhledá příspěvek podle jeho primárního klíče včetně všech fotografií.
     *
     * @param int $postId ID příspěvku
     * @return Image|null Nalezená entita Image s polem fotografií nebo null
     */
    public static function getPostById(int $postId): ?Image
    {
        self::ensureTables();
        $rows = Database::getStatement(
            "SELECT i.image_id, i.file_path, i.post_id, p.user_id, p.description, p.created_at,
                    u.login AS author_login, u.avatar_path AS author_avatar
             FROM posts p
             JOIN images i ON p.post_id = i.post_id
             JOIN users u ON p.user_id = u.user_id
             WHERE p.post_id = :id
             ORDER BY i.image_id ASC",
            ['id' => $postId]
        )->fetchAll();

        if (empty($rows)) {
            return null;
        }

        $images = [];
        foreach ($rows as $r) {
            $images[] = [
                'image_id' => (int) $r['image_id'],
                'file_path' => $r['file_path'],
            ];
        }

        return new Image(
            image_id: (int) $rows[0]['image_id'],
            user_id: (int) $rows[0]['user_id'],
            file_path: $rows[0]['file_path'],
            description: $rows[0]['description'],
            created_at: new DateTime($rows[0]['created_at']),
            author_login: $rows[0]['author_login'] ?? null,
            author_avatar: $rows[0]['author_avatar'] ?? null,
            post_id: (int) $rows[0]['post_id'],
            images: $images
        );
    }

    /**
     * Smaže příspěvek z databáze a vrátí seznam souborů fotografií ke smazání z disku.
     *
     * @param int $postId ID příspěvku
     * @return string[] Pole relativních cest k souborům
     */
    public static function deletePost(int $postId): array
    {
        self::ensureTables();
        $rows = Database::getStatement(
            "SELECT file_path FROM images WHERE post_id = :id",
            ['id' => $postId]
        )->fetchAll();

        $filePaths = array_column($rows, 'file_path');
        Database::getStatement("DELETE FROM posts WHERE post_id = :id", ['id' => $postId]);
        return $filePaths;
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
