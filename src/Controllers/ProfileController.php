<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserRepo;
use App\Models\Role;
use App\Models\Gender;
use App\Services\ImageService;
use Throwable;

/**
 * Kontroler pro zobrazení a editaci profilu přihlášeného uživatele.
 *
 * Umožňuje uživateli spravovat výhradně své vlastní osobní údaje, avatar a heslo.
 * Obsahuje striktní ochranu proti útokům typu IDOR (Insecure Direct Object References)
 * a neoprávněné eskalaci privilegií tím, že ID uživatele i jeho role jsou čteny
 * striktně z autentizované session a uživatelský formulář neumožňuje změnu role.
 */
class ProfileController extends Controller
{
    /**
     * Zobrazí stránku s profilem aktuálně přihlášeného uživatele.
     */
    public function index(): void
    {
        $this->requireAuth();

        $this->render('profile', [
            'title' => 'Můj profil',
        ]);
    }

    /**
     * Zobrazí formulář pro úpravu profilu přihlášeného uživatele.
     */
    public function edit(): void
    {
        $this->requireAuth();

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $user = UserRepo::getById($userId);

        if ($user === null) {
            $this->redirect('/login');
        }
        $_SESSION['user'] = [
            'id' => $user->user_id,
            'login' => $user->login,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'gender' => $user->gender->value,
            'avatar' => $user->avatar_path,
            'role' => $user->role->value,
        ];

        $this->render('profile_edit', [
            'title' => 'Úprava profilu',
            'user' => $_SESSION['user'],
            'old' => $_SESSION['user'],
            'errors' => [],
        ]);
    }

    /**
     * Zpracuje odeslaný formulář pro úpravu vlastního profilu.
     * DŮRAZNÉ ZABEZPEČENÍ: ID uživatele se striktně čte ze session,
     * čímž je zamezeno útokům typu IDOR a eskalaci oprávnění.
     */
    public function update(): void
    {
        $this->requireAuth();
        $this->requireCsrf();
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            $this->redirect('/login');
        }

        $currentUser = UserRepo::getById($userId);
        if ($currentUser === null) {
            $this->redirect('/login');
        }

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? null;

        $errors = [];

        if ($firstName === '' || mb_strlen($firstName) < 2) {
            $errors[] = 'Vyplňte jméno (minimálně 2 znaky).';
        }

        if ($lastName === '' || mb_strlen($lastName) < 2) {
            $errors[] = 'Vyplňte příjmení (minimálně 2 znaky).';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Zadejte platný formát e-mailové adresy.';
        } else {
            // Kontrola unikátnosti e-mailu vůči ostatním uživatelům
            foreach (UserRepo::getAll() as $otherUser) {
                if ($otherUser->user_id !== $userId && strcasecmp($otherUser->email, $email) === 0) {
                    $errors[] = 'Tento e-mail již používá jiný uživatel.';
                    break;
                }
            }
        }

        if ($phone === '' || !preg_match('/^(\+420|\+421)?\s?([1-9][0-9]{2}\s?[0-9]{3}\s?[0-9]{3})$/', $phone)) {
            $errors[] = 'Zadejte platné telefonní číslo v českém nebo slovenském formátu.';
        }

        if (!in_array($gender, ['male', 'female', 'other'], true)) {
            $errors[] = 'Vyberte platné pohlaví.';
        }

        if ($password !== '') {
            if (strlen($password) < 8) {
                $errors[] = 'Heslo musí mít alespoň 8 znaků.';
            }
            if ($passwordConfirm !== null && $passwordConfirm !== '' && $password !== $passwordConfirm) {
                $errors[] = 'Zadaná hesla se neshodují.';
            }
        }

        $newAvatarPath = null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            try {
                $newAvatarPath = ImageService::validateAndConvert($_FILES['avatar'], 'avatars');
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        } elseif (isset($_FILES['avatar']) && in_array($_FILES['avatar']['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $errors[] = 'Profilová fotografie je příliš velká.';
        }
        if (!empty($errors)) {
            if ($newAvatarPath !== null) {
                ImageService::deleteFile($newAvatarPath);
            }

            $old = array_merge($_SESSION['user'] ?? [], [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
                'gender' => $gender,
            ]);

            $this->render('profile_edit', [
                'title' => 'Úprava profilu',
                'errors' => $errors,
                'old' => $old,
                'user' => $_SESSION['user'],
            ]);
            return;
        }
        $updateData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'gender' => $gender,
        ];

        if ($password !== '') {
            $updateData['password'] = $password;
        }

        if ($newAvatarPath !== null) {
            $updateData['avatar_path'] = $newAvatarPath;
        }

        UserRepo::update($userId, $updateData);
        if ($newAvatarPath !== null && !empty($currentUser->avatar_path)) {
            ImageService::deleteFile($currentUser->avatar_path);
        }

        // Synchronizace session po úspěšné aktualizaci
        $refreshed = UserRepo::getById($userId);
        if ($refreshed !== null) {
            $_SESSION['user'] = [
                'id' => $refreshed->user_id,
                'login' => $refreshed->login,
                'first_name' => $refreshed->first_name,
                'last_name' => $refreshed->last_name,
                'email' => $refreshed->email,
                'phone' => $refreshed->phone,
                'gender' => $refreshed->gender->value,
                'avatar' => $refreshed->avatar_path,
                'role' => $refreshed->role->value,
            ];
        }

        $this->setNotification('success', 'Profil byl úspěšně upraven.');
        $this->redirect('/profile');
    }
}

