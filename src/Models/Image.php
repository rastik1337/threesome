<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;

/**
 * Doménová entita reprezentující fotografii v galerii.
 */
class Image
{
    public readonly int $image_id;
    public readonly ?int $post_id;
    public readonly int $user_id;
    public string $file_path;
    public ?string $description;
    public readonly DateTime $created_at;
    public readonly ?string $author_login;
    public readonly ?string $author_avatar;
    public array $images;
    public int $likes_count = 0;
    public bool $is_liked = false;

    /**
     * Konstruktor entity Image.
     *
     * @param int $image_id Jedinečný identifikátor fotografie
     * @param int $user_id ID autora fotografie
     * @param string $file_path Relativní cesta k souboru
     * @param string|null $description Textový popisek
     * @param DateTime $created_at Datum a čas vytvoření
     * @param string|null $author_login Login autora
     * @param string|null $author_avatar Cesta k avataru autora
     * @param int|null $post_id ID příspěvku
     * @param array<int, array{image_id: int, file_path: string}> $images Všechny fotografie v příspěvku
     * @param int $likes_count Počet lajků příspěvku
     * @param bool $is_liked Zda aktuální uživatel lajkoval příspěvek
     */
    public function __construct(
        int $image_id,
        int $user_id,
        string $file_path,
        ?string $description,
        DateTime $created_at,
        ?string $author_login = null,
        ?string $author_avatar = null,
        ?int $post_id = null,
        array $images = [],
        int $likes_count = 0,
        bool $is_liked = false
    ) {
        $this->image_id = $image_id;
        $this->post_id = $post_id;
        $this->user_id = $user_id;
        $this->file_path = $file_path;
        $this->description = $description;
        $this->created_at = $created_at;
        $this->author_login = $author_login;
        $this->author_avatar = $author_avatar;
        $this->images = !empty($images) ? $images : [['image_id' => $image_id, 'file_path' => $file_path]];
        $this->likes_count = $likes_count;
        $this->is_liked = $is_liked;
    }
}
