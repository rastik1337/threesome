<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;

/**
 * Doménová entita reprezentující interní zprávu v systému.
 */
class Message
{
    public readonly int $message_id;
    public int $source_id;
    public int $target_id;
    public ?int $reply_to_id = null;
    public ?string $subject;
    public string $body;
    public bool $is_read;
    public readonly DateTime $created_at;

    /**
     * Konstruktor entity Message.
     *
     * @param int $message_id Jedinečné ID zprávy
     * @param int $source_id ID odesílatele
     * @param int $target_id ID příjemce
     * @param string|null $subject Předmět zprávy
     * @param string $body Text zprávy
     * @param bool $is_read Stav přečtení
     * @param DateTime $created_at Čas vytvoření
     * @param int|null $reply_to_id ID zprávy, na kterou je odpovídáno
     */
    public function __construct(
        int $message_id,
        int $source_id,
        int $target_id,
        string|null $subject,
        string $body,
        bool $is_read,
        DateTime $created_at,
        ?int $reply_to_id = null
    ) {
        $this->message_id = $message_id;
        $this->source_id = $source_id;
        $this->target_id = $target_id;
        $this->subject = $subject;
        $this->body = $body;
        $this->is_read = $is_read;
        $this->created_at = $created_at;
        $this->reply_to_id = $reply_to_id;
    }
}
