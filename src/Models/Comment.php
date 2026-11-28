<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;
use JsonSerializable;

/**
 * Doménová entita reprezentující komentář k fotografii v galerii.
 */
class Comment implements JsonSerializable
{
    public readonly int $comment_id;
    public readonly ?int $post_id;
    public readonly ?int $image_id;
    public readonly int $user_id;
    public string $body;
    public readonly DateTime $created_at;
    public readonly ?string $author_login;
    public readonly ?string $author_name;
    public readonly ?string $author_avatar;

    /**
     * Konstruktor entity Comment.
     *
     * @param int $comment_id Jedinečné ID komentáře
     * @param int|null $image_id ID fotografie
     * @param int $user_id ID autora komentáře
     * @param string $body Text komentáře
     * @param DateTime $created_at Čas vytvoření
     * @param string|null $author_login Uživatelské jméno autora
     * @param string|null $author_name Celé jméno autora
     * @param string|null $author_avatar Cesta k avataru autora
     * @param int|null $post_id ID příspěvku
     */
    public function __construct(
        int $comment_id,
        ?int $image_id,
        int $user_id,
        string $body,
        DateTime $created_at,
        ?string $author_login = null,
        ?string $author_name = null,
        ?string $author_avatar = null,
        ?int $post_id = null
    ) {
        $this->comment_id = $comment_id;
        $this->image_id = $image_id;
        $this->user_id = $user_id;
        $this->body = $body;
        $this->created_at = $created_at;
        $this->author_login = $author_login;
        $this->author_name = $author_name;
        $this->author_avatar = $author_avatar;
        $this->post_id = $post_id;
    }

    /**
     * Serializuje data komentáře do JSON formátu pro AJAX odpovědi.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'comment_id' => $this->comment_id,
            'post_id' => $this->post_id,
            'image_id' => $this->image_id,
            'user_id' => $this->user_id,
            'body' => $this->body,
            'created_at' => $this->created_at->format('c'),
            'created_at_formatted' => $this->created_at->format('d. m. Y H:i'),
            'author_login' => $this->author_login,
            'author_name' => $this->author_name,
            'author_avatar' => $this->author_avatar,
            'login' => $this->author_login,
            'name' => $this->author_name,
            'avatar_path' => $this->author_avatar,
        ];
    }
}
