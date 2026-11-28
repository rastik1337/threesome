<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CommentRepo;
use App\Models\ImageRepo;
use App\Models\LikeRepo;
use App\Services\ImageService;
use Exception;

/**
 * Kontroler pro správu veřejné fotogalerie.
 *
 * Zajišťuje nahrávání nových fotografií přihlášenými uživateli s automatickým
 * grafickým zpracováním (převod do JPEG, kvalita 90, šířka 800 px)
 * a bezpečné mazání fotografií jejich autorem nebo moderátorem (administrátorem).
 */
class GalleryController extends Controller
{
    /**
     * Zpracuje nahrání jedné či více fotografií do fotogalerie.
     * Vyžaduje přihlášení (requireAuth) a platný CSRF token (requireCsrf).
     */
    public function handleUpload(): void
    {
        $this->requireAuth();
        if (empty($_FILES) && empty($_POST) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
            $this->setNotification('error', 'Nahraný soubor je příliš velký (překročil limit serveru).');
            $this->redirect('/');
        }

        $this->requireCsrf();

        $rawFiles = $_FILES['photos'] ?? $_FILES['photo'] ?? $_FILES['image'] ?? null;
        if (!$rawFiles) {
            $this->setNotification('error', 'Vyberte fotografii k nahrání.');
            $this->redirect('/');
        }
        $filesToProcess = [];
        if (is_array($rawFiles['name'])) {
            $count = count($rawFiles['name']);
            for ($i = 0; $i < $count; $i++) {
                if (($rawFiles['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $filesToProcess[] = [
                    'name' => $rawFiles['name'][$i],
                    'type' => $rawFiles['type'][$i] ?? '',
                    'tmp_name' => $rawFiles['tmp_name'][$i],
                    'error' => $rawFiles['error'][$i],
                    'size' => $rawFiles['size'][$i],
                ];
            }
        } else {
            if ($rawFiles['error'] !== UPLOAD_ERR_NO_FILE) {
                $filesToProcess[] = $rawFiles;
            }
        }

        if (empty($filesToProcess)) {
            $this->setNotification('error', 'Vyberte alespoň jednu fotografii k nahrání.');
            $this->redirect('/');
        }

        foreach ($filesToProcess as $file) {
            if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
                $this->setNotification('error', 'Některá z fotografií je příliš velká (překročila limit velikosti).');
                $this->redirect('/');
            }
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $this->setNotification('error', 'Chyba při nahrávání souboru na server (kód chyby: ' . $file['error'] . ').');
                $this->redirect('/');
            }
        }

        $description = trim($_POST['description'] ?? '');
        $savedPaths = [];

        try {
            // Zpracování každého obrázku přes Imagick (800 px šířka, JPEG q90, odstranění EXIF)
            foreach ($filesToProcess as $file) {
                $savedPaths[] = ImageService::validateAndConvert($file, 'photos');
            }

            ImageRepo::createPostWithImages(
                userId: $_SESSION['user']['id'],
                filePaths: $savedPaths,
                description: $description !== '' ? $description : null
            );
            $this->setNotification('success', count($savedPaths) > 1 ? 'Fotografie byly úspěšně nahrány.' : 'Fotografie byla úspěšně nahrána.');
        } catch (Exception $e) {
            foreach ($savedPaths as $path) {
                ImageService::deleteFile($path);
            }
            $this->setNotification('error', $e->getMessage());
        }

        $this->redirect('/');
    }

    /**
     * Zpracuje smazání fotografie či celého příspěvku z fotogalerie.
     * Smazat příspěvek smí výhradně jeho vlastník (autor) nebo administrátor systému.
     */
    public function delete(): void
    {
        $this->requireAuth();
        $this->requireCsrf();

        $postId = intval($_POST['post_id'] ?? 0);
        $imageId = intval($_POST['image_id'] ?? 0);

        if ($postId <= 0 && $imageId <= 0) {
            $this->redirect('/');
        }

        $currentUserId = $_SESSION['user']['id'] ?? null;
        $role = strtolower((string) ($_SESSION['user']['role'] ?? ''));
        $isAdmin = $role === 'admin';
        if ($postId > 0) {
            $post = ImageRepo::getPostById($postId);
            if (!$post) {
                $this->setNotification('error', 'Příspěvek nebyl nalezen.');
                $this->redirect('/');
            }

            $isOwner = $post->user_id === $currentUserId;
            if (!$isOwner && !$isAdmin) {
                $this->setNotification('error', 'Nemáte oprávnění ke smazání tohoto příspěvku.');
                $this->redirect('/');
            }

            $files = ImageRepo::deletePost($postId);
            foreach ($files as $filePath) {
                ImageService::deleteFile($filePath);
            }

            $this->setNotification('success', 'Příspěvek byl smazán.');
            $this->redirect('/');
        }
        $image = ImageRepo::getById($imageId);
        if (!$image) {
            $this->setNotification('error', 'Fotografie nebyla nalezena.');
            $this->redirect('/');
        }

        $isOwner = $image->user_id === $currentUserId;
        if (!$isOwner && !$isAdmin) {
            $this->setNotification('error', 'Nemáte oprávnění ke smazání této fotografie.');
            $this->redirect('/');
        }

        if ($image->post_id !== null) {
            $files = ImageRepo::deletePost($image->post_id);
            foreach ($files as $filePath) {
                ImageService::deleteFile($filePath);
            }
        } else {
            ImageService::deleteFile($image->file_path);
            ImageRepo::delete($imageId);
        }

        $this->setNotification('success', 'Fotografie byla smazána.');
        $this->redirect('/');
    }

    /**
     * Asynchronní AJAX endpoint pro načtení komentářů k danému příspěvku (nebo fotografii).
     * GET /gallery/comments?post_id={id} nebo GET /gallery/comments?image_id={id}
     */
    public function getComments(): void
    {
        $postId = intval($_GET['post_id'] ?? 0);
        $imageId = intval($_GET['image_id'] ?? 0);

        if ($postId <= 0 && $imageId > 0) {
            $img = ImageRepo::getById($imageId);
            $postId = $img?->post_id ?? $imageId;
        }

        if ($postId <= 0) {
            http_response_code(400);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Neplatné ID příspěvku nebo fotografie.']);
            exit;
        }

        try {
            $comments = CommentRepo::getByPost($postId);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => true,
                'comments' => $comments,
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Chyba při načítání komentářů.']);
        }
        exit;
    }

    /**
     * Asynchronní AJAX endpoint pro přidání nového komentáře k příspěvku (či fotografii).
     * POST /gallery/comment
     * Vyžaduje přihlášení a platný CSRF token.
     */
    public function addComment(): void
    {
        if (!isset($_SESSION['user'])) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Pro přidání komentáře se musíte přihlásit.']);
            exit;
        }

        $input = null;
        $rawInput = file_get_contents('php://input');
        if (!empty($rawInput)) {
            $input = json_decode($rawInput, true);
            if (is_array($input) && isset($input['csrf_token']) && empty($_POST['csrf_token'])) {
                $_POST['csrf_token'] = (string) $input['csrf_token'];
            }
        }

        $this->requireCsrf();

        $postId = intval($_POST['post_id'] ?? 0);
        $imageId = intval($_POST['image_id'] ?? 0);
        $body = trim((string) ($_POST['body'] ?? ''));

        // Podpora pro JSON tělo požadavku
        if (is_array($input)) {
            if ($postId <= 0 && isset($input['post_id'])) {
                $postId = intval($input['post_id']);
            }
            if ($imageId <= 0 && isset($input['image_id'])) {
                $imageId = intval($input['image_id']);
            }
            if ($body === '' && isset($input['body'])) {
                $body = trim((string) $input['body']);
            }
        }

        // Pokud byl předán pouze image_id, odvodíme post_id
        if ($postId <= 0 && $imageId > 0) {
            $img = ImageRepo::getById($imageId);
            $postId = $img?->post_id ?? $imageId;
        }

        if ($postId <= 0) {
            http_response_code(400);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Neplatné ID příspěvku nebo fotografie.']);
            exit;
        }

        if ($body === '') {
            http_response_code(400);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Vyplňte text komentáře.']);
            exit;
        }

        if (strlen($body) > 5000) {
            http_response_code(400);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Komentář je příliš dlouhý (maximum je 5 000 znaků).']);
            exit;
        }

        $userId = intval($_SESSION['user']['id']);

        try {
            $commentId = CommentRepo::create($postId, $userId, $body, $imageId > 0 ? $imageId : null);
            $comment = CommentRepo::getById($commentId);

            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => true,
                'comment' => $comment,
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Chyba při ukládání komentáře.']);
        }
        exit;
    }

    /**
     * Asynchronní AJAX endpoint pro přidání nebo odebrání lajku (to se mi líbí) u příspěvku.
     * POST /gallery/like
     * Vyžaduje přihlášení a platný CSRF token.
     */
    public function toggleLike(): void
    {
        if (!isset($_SESSION['user'])) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Pro označení to se mi líbí se musíte přihlásit.']);
            exit;
        }

        $input = null;
        $rawInput = file_get_contents('php://input');
        if (!empty($rawInput)) {
            $input = json_decode($rawInput, true);
            if (is_array($input) && isset($input['csrf_token']) && empty($_POST['csrf_token'])) {
                $_POST['csrf_token'] = (string) $input['csrf_token'];
            }
        }

        $this->requireCsrf();

        $postId = intval($_POST['post_id'] ?? 0);
        if ($postId <= 0 && is_array($input) && isset($input['post_id'])) {
            $postId = intval($input['post_id']);
        }

        if ($postId <= 0) {
            http_response_code(400);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Neplatné ID příspěvku.']);
            exit;
        }

        $userId = intval($_SESSION['user']['id']);

        try {
            $liked = LikeRepo::toggleLike($postId, $userId);
            $count = LikeRepo::getLikesCount($postId);

            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => true,
                'liked' => $liked,
                'count' => $count,
            ]);
        } catch (\Throwable $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'error' => 'Chyba při zpracování lajku.']);
        }
        exit;
    }
}
