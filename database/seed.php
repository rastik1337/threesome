<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Core/Database.php';
require_once __DIR__ . '/../src/Core/Encryption.php';

use App\Core\Database;
use App\Core\Encryption;

if (getenv('ENCRYPTION_KEY') === false || getenv('ENCRYPTION_KEY') === '') {
    fwrite(STDERR, "seed: ENCRYPTION_KEY is not set.\n");
    exit(1);
}

// Wait for PostgreSQL and schema initialization from 01-schema.sql.
$pdo = null;
$userCount = null;
for ($attempt = 1; $attempt <= 15; $attempt++) {
    try {
        $pdo = Database::getConnection();
        $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        break;
    } catch (Throwable $e) {
        if ($attempt === 15) {
            fwrite(STDERR, "seed: database not ready: {$e->getMessage()}\n");
            exit(1);
        }
        sleep(1);
    }
}

if ($userCount > 0) {
    exit(0);
}

$users = [
    [
        'login' => 'admin',
        'password' => 'admin',
        'first_name' => 'Admin',
        'last_name' => 'Admin',
        'email' => 'admin@gallery.com',
        'phone' => '777111555',
        'gender' => 'other',
        'role' => 'admin',
    ],
    [
        'login' => 'novak',
        'password' => 'password123',
        'first_name' => 'Jan',
        'last_name' => 'Novák',
        'email' => 'novak@gallery.cz',
        'phone' => '+420 777 222 333',
        'gender' => 'male',
        'role' => 'user',
    ],
    [
        'login' => 'svobodova',
        'password' => 'password123',
        'first_name' => 'Eva',
        'last_name' => 'Svobodová',
        'email' => 'svobodova@gallery.cz',
        'phone' => '+420 777 444 555',
        'gender' => 'female',
        'role' => 'user',
    ],
];

$pdo->beginTransaction();

try {
    $insertUser = $pdo->prepare(
        'INSERT INTO users (login, password, first_name, last_name, email, phone, gender, avatar_path, role)
         VALUES (:login, :password, :first_name, :last_name, :email, :phone, :gender, NULL, :role)
         RETURNING user_id'
    );

    $userIds = [];
    foreach ($users as $user) {
        $insertUser->execute([
            'login' => $user['login'],
            'password' => password_hash($user['password'], PASSWORD_DEFAULT),
            'first_name' => Encryption::encrypt($user['first_name']),
            'last_name' => Encryption::encrypt($user['last_name']),
            'email' => Encryption::encrypt($user['email']),
            'phone' => Encryption::encrypt($user['phone']),
            'gender' => $user['gender'],
            'role' => $user['role'],
        ]);
        $userIds[$user['login']] = (int) $insertUser->fetchColumn();
    }

    $insertMessage = $pdo->prepare(
        'INSERT INTO messages (source_id, target_id, subject, body, is_read, created_at, reply_to_id)
         VALUES (:source_id, :target_id, :subject, :body, :is_read, :created_at, :reply_to_id)
         RETURNING message_id'
    );

    $messages = [
        [
            'key' => 'novak_photo',
            'source' => 'novak',
            'target' => 'admin',
            'subject' => 'Dotaz na novou fotografii',
            'body' => 'Ahoj admine, nahrál jsem novou fotku do galerie. Můžeš se na ni prosím podívat? Díky, Jan Novák.',
            'is_read' => false,
            'created_at' => '2026-11-01 21:00:00',
            'reply_to' => null,
        ],
        [
            'key' => 'svobodova_profile',
            'source' => 'svobodova',
            'target' => 'admin',
            'subject' => 'Žádost o změnu údajů',
            'body' => 'Dobrý den, chtěla bych se zeptat, jak mohu aktualizovat své telefonní číslo v profilu. Děkuji, Eva Svobodová.',
            'is_read' => true,
            'created_at' => '2026-11-01 19:30:00',
            'reply_to' => null,
        ],
        [
            'key' => 'admin_reply',
            'source' => 'admin',
            'target' => 'svobodova',
            'subject' => 'Re: Žádost o změnu údajů',
            'body' => 'Dobrý den, své údaje můžete jednoduše upravit po přihlášení ve svém profilu. S pozdravem, Administrátor.',
            'is_read' => true,
            'created_at' => '2026-11-01 20:15:00',
            'reply_to' => 'svobodova_profile',
        ],
        [
            'key' => 'novak_praise',
            'source' => 'novak',
            'target' => 'svobodova',
            'subject' => 'Pochvala fotek',
            'body' => 'Ahoj Evo, tvoje fotky v galerii jsou skvělé! Těším se na další příspěvky. Honza',
            'is_read' => false,
            'created_at' => '2026-11-01 21:15:00',
            'reply_to' => null,
        ],
    ];

    $messageIds = [];
    foreach ($messages as $msg) {
        $replyToId = $msg['reply_to'] !== null ? $messageIds[$msg['reply_to']] : null;

        $insertMessage->bindValue(':source_id', $userIds[$msg['source']], PDO::PARAM_INT);
        $insertMessage->bindValue(':target_id', $userIds[$msg['target']], PDO::PARAM_INT);
        $insertMessage->bindValue(':subject', Encryption::encrypt($msg['subject']), PDO::PARAM_STR);
        $insertMessage->bindValue(':body', Encryption::encrypt($msg['body']), PDO::PARAM_STR);
        $insertMessage->bindValue(':is_read', $msg['is_read'], PDO::PARAM_BOOL);
        $insertMessage->bindValue(':created_at', $msg['created_at'], PDO::PARAM_STR);
        $insertMessage->bindValue(':reply_to_id', $replyToId, $replyToId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $insertMessage->execute();

        $messageIds[$msg['key']] = (int) $insertMessage->fetchColumn();
    }

    $pdo->commit();
    fwrite(STDOUT, "seed: default users and messages inserted.\n");
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "seed: failed: {$e->getMessage()}\n");
    exit(1);
}
