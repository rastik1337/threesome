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
     * Vloží nový komentář k fotografii.
     *
     * @param int $imageId ID fotografie
     * @param int $userId ID autora komentáře
     * @param string $body Text komentáře
     * @return int ID nově vytvořeného komentáře
     */
    public static function create(int $imageId, int $userId, string $body): int
    {
        $stmt = Database::getStatement(
            "INSERT INTO comments (image_id, user_id, body)
             VALUES (:image_id, :user_id, :body)
             RETURNING comment_id",
            [
                'image_id' => $imageId,
                'user_id' => $userId,
                'body' => $body,
            ]
        );
        $res = $stmt->fetch();
        return intval($res['comment_id'] ?? 0);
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
                image_id: intval($row['image_id']),
                user_id: intval($row['user_id']),
                body: (string) $row['body'],
                created_at: new DateTime($row['created_at']),
                author_login: $row['login'] ?? null,
                author_name: $authorName,
                author_avatar: $row['avatar_path'] ?? null,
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
            image_id: intval($row['image_id']),
            user_id: intval($row['user_id']),
            body: (string) $row['body'],
            created_at: new DateTime($row['created_at']),
            author_login: $row['login'] ?? null,
            author_name: $authorName,
            author_avatar: $row['avatar_path'] ?? null,
        );
    }
}
