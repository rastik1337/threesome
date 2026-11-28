<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Encryption;
use DateTime;

/**
 * Repozitář pro správu komentářů k fotografiím v databázi PostgreSQL.
 */
class CommentRepo
{
    /**
     * Vloží nový komentář k příspěvku (volitelně s vazbou na konkrétní fotografii).
     *
     * @param int $postId ID příspěvku
     * @param int $userId ID autora komentáře
     * @param string $body Text komentáře
     * @param int|null $imageId Volitelné ID konkrétní fotografie
     * @return int ID nově vytvořeného komentáře
     */
    public static function create(int $postId, int $userId, string $body, ?int $imageId = null): int
    {
        // Pro případ zpětné kompatibility: pokud nebyl předán image_id a v posts záznam s $postId neexistuje,
        // zkontrolujeme, zda $postId není ve skutečnosti image_id
        if ($imageId === null) {
            $checkPost = Database::getStatement("SELECT post_id FROM posts WHERE post_id = :pid", ['pid' => $postId])->fetch();
            if (!$checkPost) {
                $img = Database::getStatement("SELECT post_id, image_id FROM images WHERE image_id = :iid", ['iid' => $postId])->fetch();
                if ($img) {
                    $imageId = (int) $img['image_id'];
                    $postId = (int) $img['post_id'];
                }
            }
        }

        $stmt = Database::getStatement(
            "INSERT INTO comments (post_id, image_id, user_id, body)
             VALUES (:post_id, :image_id, :user_id, :body)
             RETURNING comment_id",
            [
                'post_id' => $postId,
                'image_id' => $imageId,
                'user_id' => $userId,
                'body' => $body,
            ]
        );
        $res = $stmt->fetch();
        return intval($res['comment_id'] ?? 0);
    }

    /**
     * Načte všechny komentáře pro daný příspěvek seřazené od nejstarších (chronologicky).
     *
     * @param int $postId ID příspěvku
     * @return list<Comment> Seznam komentářů
     */
    public static function getByPost(int $postId): array
    {
        $stmt = Database::getStatement(
            "SELECT c.*, u.login, u.first_name, u.last_name, u.avatar_path
             FROM comments c
             JOIN users u ON c.user_id = u.user_id
             WHERE c.post_id = :post_id
             ORDER BY c.created_at ASC",
            ['post_id' => $postId]
        );
        $rows = $stmt->fetchAll();

        $comments = [];
        foreach ($rows as $row) {
            $firstName = !empty($row['first_name']) ? Encryption::decrypt($row['first_name']) : '';
            $lastName = !empty($row['last_name']) ? Encryption::decrypt($row['last_name']) : '';
            $fullName = trim($firstName . ' ' . $lastName);
            $authorName = $fullName !== '' ? $fullName : ('@' . ($row['login'] ?? ''));

            $comments[] = new Comment(
                comment_id: intval($row['comment_id']),
                image_id: isset($row['image_id']) && $row['image_id'] !== null ? intval($row['image_id']) : null,
                user_id: intval($row['user_id']),
                body: (string) $row['body'],
                created_at: new DateTime($row['created_at']),
                author_login: $row['login'] ?? null,
                author_name: $authorName,
                author_avatar: $row['avatar_path'] ?? null,
                post_id: isset($row['post_id']) && $row['post_id'] !== null ? intval($row['post_id']) : null,
            );
        }

        return $comments;
    }

    /**
     * Načte všechny komentáře pro danou fotografii seřazené od nejstarších (chronologicky).
     *
     * @param int $imageId ID fotografie
     * @return list<Comment> Seznam komentářů
     */
    public static function getByImage(int $imageId): array
    {
        $stmt = Database::getStatement(
            "SELECT c.*, u.login, u.first_name, u.last_name, u.avatar_path
             FROM comments c
             JOIN users u ON c.user_id = u.user_id
             WHERE c.image_id = :image_id
             ORDER BY c.created_at ASC",
            ['image_id' => $imageId]
        );
        $rows = $stmt->fetchAll();

        $comments = [];
        foreach ($rows as $row) {
            $firstName = !empty($row['first_name']) ? Encryption::decrypt($row['first_name']) : '';
            $lastName = !empty($row['last_name']) ? Encryption::decrypt($row['last_name']) : '';
            $fullName = trim($firstName . ' ' . $lastName);
            $authorName = $fullName !== '' ? $fullName : ('@' . ($row['login'] ?? ''));

            $comments[] = new Comment(
                comment_id: intval($row['comment_id']),
                image_id: isset($row['image_id']) && $row['image_id'] !== null ? intval($row['image_id']) : null,
                user_id: intval($row['user_id']),
                body: (string) $row['body'],
                created_at: new DateTime($row['created_at']),
                author_login: $row['login'] ?? null,
                author_name: $authorName,
                author_avatar: $row['avatar_path'] ?? null,
                post_id: isset($row['post_id']) && $row['post_id'] !== null ? intval($row['post_id']) : null,
            );
        }

        return $comments;
    }

    /**
     * Vyhledá komentář podle ID.
     *
     * @param int $commentId ID komentáře
     * @return Comment|null
     */
    public static function getById(int $commentId): ?Comment
    {
        $stmt = Database::getStatement(
            "SELECT c.*, u.login, u.first_name, u.last_name, u.avatar_path
             FROM comments c
             JOIN users u ON c.user_id = u.user_id
             WHERE c.comment_id = :comment_id",
            ['comment_id' => $commentId]
        );
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $firstName = !empty($row['first_name']) ? Encryption::decrypt($row['first_name']) : '';
        $lastName = !empty($row['last_name']) ? Encryption::decrypt($row['last_name']) : '';
        $fullName = trim($firstName . ' ' . $lastName);
        $authorName = $fullName !== '' ? $fullName : ('@' . ($row['login'] ?? ''));

        return new Comment(
            comment_id: intval($row['comment_id']),
            image_id: isset($row['image_id']) && $row['image_id'] !== null ? intval($row['image_id']) : null,
            user_id: intval($row['user_id']),
            body: (string) $row['body'],
            created_at: new DateTime($row['created_at']),
            author_login: $row['login'] ?? null,
            author_name: $authorName,
            author_avatar: $row['avatar_path'] ?? null,
            post_id: isset($row['post_id']) && $row['post_id'] !== null ? intval($row['post_id']) : null,
        );
    }
}
