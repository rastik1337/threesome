<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Encryption;
use DateTime;

/**
 * Repozitář pro správu interních zpráv v databázi PostgreSQL.
 *
 * Zajišťuje ukládání zašifrovaných zpráv, výběr doručené a odeslané pošty,
 * počítání nepřečtených zpráv pro notifikace a změnu stavu přečtení.
 */
class MessageRepo
{
    /**
     * Vloží novou interní zprávu do databáze (s předem zašifrovaným předmětem a tělem).
     *
     * @param array<string, mixed> $message Asociativní pole s klíči source_id, target_id, subject, body, reply_to_id
     * @return int ID nově vytvořené zprávy
     */
    public static function create(array $message): int
    {
        $stmt = Database::getStatement(
            "INSERT INTO messages (source_id, target_id, subject, body, reply_to_id)
            VALUES (:source_id, :target_id, :subject, :body, :reply_to_id)
            RETURNING message_id",
            [
                'source_id' => $message['source_id'],
                'target_id' => $message['target_id'],
                'subject' => $message['subject'],
                'body' => $message['body'],
                'reply_to_id' => !empty($message['reply_to_id']) ? intval($message['reply_to_id']) : null,
            ],
        );
        $res = $stmt->fetch();
        return intval($res['message_id'] ?? 0);
    }

    /**
     * Načte všechny odeslané zprávy daného uživatele seřazené od nejnovějších.
     *
     * @param int $userId ID odesílatele
     * @return array<int, array<string, mixed>> Seznam řádků odeslaných zpráv
     */
    public static function getOutgoingAll(int $userId): array
    {
        $rows = Database::getStatement(
            "SELECT m.*, u.login AS target_login, u.first_name AS target_first_name, u.last_name AS target_last_name
             FROM messages m
             LEFT JOIN users u ON m.target_id = u.user_id
             WHERE m.source_id = :id
             ORDER BY m.created_at DESC",
            ["id" => $userId],
        )->fetchAll();

        foreach ($rows as &$row) {
            $firstName = !empty($row['target_first_name']) ? Encryption::decrypt($row['target_first_name']) : '';
            $lastName = !empty($row['target_last_name']) ? Encryption::decrypt($row['target_last_name']) : '';
            $fullName = trim($firstName . ' ' . $lastName);
            $row['target_name'] = $fullName !== '' ? $fullName : ('@' . ($row['target_login'] ?? ''));
        }
        unset($row);

        return $rows;
    }

    /**
     * Načte všechny přijaté zprávy daného uživatele seřazené od nejnovějších.
     *
     * @param int $userId ID příjemce
     * @return array<int, array<string, mixed>> Seznam řádků přijatých zpráv
     */
    public static function getIncomingAll(int $userId): array
    {
        $rows = Database::getStatement(
            "SELECT m.*, u.login AS source_login, u.first_name AS source_first_name, u.last_name AS source_last_name
             FROM messages m
             LEFT JOIN users u ON m.source_id = u.user_id
             WHERE m.target_id = :id
             ORDER BY m.created_at DESC",
            ["id" => $userId],
        )->fetchAll();

        foreach ($rows as &$row) {
            $firstName = !empty($row['source_first_name']) ? Encryption::decrypt($row['source_first_name']) : '';
            $lastName = !empty($row['source_last_name']) ? Encryption::decrypt($row['source_last_name']) : '';
            $fullName = trim($firstName . ' ' . $lastName);
            $row['source_name'] = $fullName !== '' ? $fullName : ('@' . ($row['source_login'] ?? ''));
        }
        unset($row);

        return $rows;
    }

    /**
     * Spočítá počet nepřečtených příchozích zpráv pro daného uživatele.
     * Využívá se pro odznak v navigaci a AJAX polling.
     *
     * @param int $userId ID příjemce
     * @return int Počet nepřečtených zpráv
     */
    public static function getIncomingUnreadCount(int $userId): int
    {
        // Rychlý agregační dotaz pro zjištění nepřečtených zpráv
        $arr = Database::getStatement(
            "SELECT COUNT(*) AS cnt FROM messages WHERE target_id = :user_id AND is_read = FALSE",
            ["user_id" => $userId],
        )->fetch();

        return intval($arr['cnt'] ?? 0);
    }

    /**
     * Vyhledá zprávu podle ID a transparentně dešifruje její předmět a tělo.
     *
     * @param int $messageId ID zprávy
     * @return Message|null Dešifrovaná entita Message nebo null
     */
    public static function getById(int $messageId): ?Message
    {
        $arr = Database::getStatement(
            "SELECT * FROM messages WHERE message_id = :message_id",
            ['message_id' => $messageId],
        )->fetch();

        if (!$arr) {
            return null;
        }

        // Automatické dešifrování předmětu a těla zprávy pomocí symetrického klíče
        return new Message(
            message_id: intval($arr['message_id']),
            source_id: intval($arr["source_id"]),
            target_id: intval($arr["target_id"]),
            subject: $arr['subject'] != null ? Encryption::decrypt($arr['subject']) : null,
            body: Encryption::decrypt($arr['body']),
            is_read: (bool) $arr["is_read"],
            created_at: new DateTime($arr['created_at']),
            reply_to_id: !empty($arr['reply_to_id']) ? intval($arr['reply_to_id']) : null,
        );
    }

    /**
     * Načte kompletní historii vlákna konverzace pro danou zprávu,
     * dohledá strom předchůdců i následných odpovědí a vrátí je seřazené chronologicky.
     *
     * @param int $messageId ID zprávy
     * @return array<int, array<string, mixed>> Seznam zpráv ve vlákně s údaji o autorovi
     */
    public static function getThread(int $messageId): array
    {
        // 1. Dohledání kořenové zprávy konverzace stoupáním po reply_to_id
        $currentId = $messageId;
        $visited = [];
        while ($currentId !== null && !isset($visited[$currentId])) {
            $visited[$currentId] = true;
            $row = Database::getStatement(
                "SELECT reply_to_id FROM messages WHERE message_id = :id",
                ['id' => $currentId]
            )->fetch();

            if (!$row || empty($row['reply_to_id'])) {
                break;
            }
            $currentId = intval($row['reply_to_id']);
        }
        $rootId = $currentId;
        if ($rootId === null) {
            return [];
        }

        // 2. Načtení všech zpráv ve vlákně od kořenové zprávy
        $query = "WITH RECURSIVE thread AS (
            SELECT message_id FROM messages WHERE message_id = :root_id
            UNION ALL
            SELECT m.message_id FROM messages m JOIN thread t ON m.reply_to_id = t.message_id
        )
        SELECT m.*, u.login AS author_login, u.first_name AS author_first_name, u.last_name AS author_last_name, u.avatar_path AS author_avatar
        FROM messages m
        JOIN thread t ON m.message_id = t.message_id
        LEFT JOIN users u ON m.source_id = u.user_id
        ORDER BY m.created_at ASC";

        $rows = Database::getStatement($query, ['root_id' => $rootId])->fetchAll();

        foreach ($rows as &$row) {
            $firstName = !empty($row['author_first_name']) ? Encryption::decrypt($row['author_first_name']) : '';
            $lastName = !empty($row['author_last_name']) ? Encryption::decrypt($row['author_last_name']) : '';
            $fullName = trim($firstName . ' ' . $lastName);
            $row['author_name'] = $fullName !== '' ? $fullName : ('@' . ($row['author_login'] ?? ''));
            $row['subject'] = !empty($row['subject']) ? Encryption::decrypt($row['subject']) : '';
            $row['body'] = !empty($row['body']) ? Encryption::decrypt($row['body']) : '';
        }
        unset($row);

        return $rows;
    }

    /**
     * Nastaví zprávu jako přečtenou.
     * Omezení target_id = :user_id garantuje, že zprávu může označit pouze její skutečný adresát.
     *
     * @param int $messageId ID zprávy
     * @param int $userId ID přihlášeného příjemce
     */
    public static function setIsRead(int $messageId, int $userId): void
    {
        Database::getStatement(
            "UPDATE messages SET is_read = TRUE WHERE message_id = :message_id AND target_id = :user_id",
            ["message_id" => $messageId, "user_id" => $userId],
        );
    }
}
