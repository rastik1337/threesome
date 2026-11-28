<?php

declare(strict_types=1);

/**
 * Vstupní bod webové aplikace (Front Controller Pattern).
 *
 * Zajišťuje registraci automatického načítání tříd podle standardu PSR-4,
 * definici mapování URL tras na akce kontrolerů a spuštění směrovače (Router::dispatch).
 *
 */
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\ProfileController;
use App\Controllers\GalleryController;
use App\Controllers\MailboxController;
use App\Controllers\AdminController;
Router::get('/', [HomeController::class, 'index']);
Router::get('/profile', [ProfileController::class, 'index']);
Router::get('/profile/edit', [ProfileController::class, 'edit']);
Router::post('/profile/edit', [ProfileController::class, 'update']);

// 3. Administrační rozhraní a správa uživatelů (RBAC - pouze Admin)
Router::get('/admin/users', [AdminController::class, 'index']);
Router::get('/admin/users/edit', [AdminController::class, 'edit']);
Router::post('/admin/users/edit', [AdminController::class, 'update']);

// 4. Správa fotografií (Nahrávání a mazání)
Router::post('/gallery/upload', [GalleryController::class, 'handleUpload']);
Router::post('/gallery/delete', [GalleryController::class, 'delete']);
Router::get('/gallery/comments', [GalleryController::class, 'getComments']);
Router::post('/gallery/comment', [GalleryController::class, 'addComment']);
Router::post('/gallery/like', [GalleryController::class, 'toggleLike']);
Router::get('/login', [AuthController::class, 'login']);
Router::post('/login', [AuthController::class, 'handleLogin']);
Router::get('/register', [AuthController::class, 'register']);
Router::post('/register', [AuthController::class, 'handleRegister']);
Router::get('/logout', [AuthController::class, 'logout']);
Router::post('/logout', [AuthController::class, 'logout']);
Router::get('/mailbox', [MailboxController::class, 'inbox']);
Router::get('/mailbox/compose', [MailboxController::class, 'compose']);
Router::get('/mailbox/unread-count', [MailboxController::class, 'unreadCount']);
Router::post('/mailbox/send', [MailboxController::class, 'send']);
Router::post('/mailbox/read', [MailboxController::class, 'markAsRead']);

// Spuštění vyhodnocení požadavku a dispečinku řízení
Router::dispatch();
