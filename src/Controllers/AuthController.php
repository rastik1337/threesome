<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Encryption;
use App\Models\UserRepo;
use App\Services\ImageService;
use Exception;

/**
 * Kontroler pro autentizaci a správu uživatelských relací.
 *
 * Zajišťuje registraci nových uživatelů včetně šifrování GDPR údajů a nahrání avatara,
 * bezpečné přihlašování s ochranou proti session fixation a bezpečné odhlášení.
 * Hašování a ověřování hesel využívá standardní rozhraní PHP Password Hashing API (algoritmus Bcrypt).
 *
 */
class AuthController extends Controller
{
    /**
     * Zobrazí přihlašovací formulář pro nepřihlášené návštěvníky.
     */
    public function login(): void
    {
        $this->requireGuest();
        $this->render('login', ['title' => 'Přihlášení']);
    }

    /**
     * Zobrazí registrační formulář pro nepřihlášené návštěvníky.
     */
    public function register(): void
    {
        $this->requireGuest();
        $this->render('register', ['title' => 'Registrace']);
    }

    /**
     * Zpracuje odeslaný přihlašovací formulář.
     *
     * Ověří existenci uživatele, zkontroluje heslo přes password_verify(),
     * provede regeneraci ID relace proti session fixation a uloží uživatele do sezení.
     */
    public function handleLogin(): void
    {
        $this->requireGuest();
        $this->requireCsrf();
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        $errors = [];
        if ($login === '') {
            $errors[] = 'Vyplňte přihlašovací jméno.';
        }
        if ($password === '') {
            $errors[] = 'Vyplňte heslo.';
        }
        $user = UserRepo::getByLogin($login);
        if (!$user || !password_verify($password, $user->password)) {
            $errors[] = "Špatné údaje";
        }

        if (!empty($errors)) {
            $this->render('login', [
                'title' => 'Přihlášení',
                'errors' => $errors,
                'old' => ['login' => $login],
            ]);
            return;
        }
        session_regenerate_id(true);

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
        $_SESSION['last_activity'] = time();

        $this->setNotification('success', 'Byli jste úspěšně přihlášeni.');
        $this->redirect('/');
    }

    /**
     * Zpracuje registraci nového uživatelského účtu.
     *
     * Provádí komplexní validaci vstupů, zpracování avatara přes Imagick (800px JPEG q90),
     * šifrování osobních údajů podléhajících GDPR (AES-256-CBC) a hašování hesla (Bcrypt).
     */
    public function handleRegister(): void
    {
        $this->requireGuest();
        $this->requireCsrf();
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';

        $errors = [];
        if ($firstName === '') {
            $errors[] = 'Vyplňte jméno.';
        }
        if ($lastName === '') {
            $errors[] = 'Vyplňte příjmení.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Zadejte platný formát e-mailu.';
        }
        if ($phone === '' || !preg_match('/^(\+420|\+421)?\s?([1-9][0-9]{2}\s?[0-9]{3}\s?[0-9]{3})$/', $phone)) {
            $errors[] = 'Zadejte platné české nebo slovenské telefonní číslo.';
        }
        if (!in_array($gender, ['male', 'female', 'other'], true)) {
            $errors[] = 'Vyberte pohlaví.';
        }
        if ($login === '' || strlen($login) < 3 || !preg_match('/^[a-zA-Z0-9_-]+$/', $login)) {
            $errors[] = 'Uživatelské jméno musí mít alespoň 3 znaky.';
        }
        if ($password === '' || strlen($password) < 8) {
            $errors[] = 'Heslo musí mít alespoň 8 znaků.';
        }
        $avatarPath = null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            try {
                // Konverze obrázku přes Imagick na jednotnou šířku 800 px a formát JPEG kvality 90
                $avatarPath = ImageService::validateAndConvert($_FILES['avatar'], 'avatars');
            } catch (Exception $e) {
                $errors[] = $e->getMessage();
            }
        } elseif (isset($_FILES['avatar']) && in_array($_FILES['avatar']['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $errors[] = 'Profilová fotografie je příliš velká (překročila limit velikosti).';
        }

        if (empty($errors)) {
            try {
                // Vložení uživatele s šifrováním GDPR osobních údajů a Bcrypt hashem hesla
                UserRepo::create([
                    'login' => $login,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'first_name' => Encryption::encrypt($firstName),
                    'last_name' => Encryption::encrypt($lastName),
                    'email' => Encryption::encrypt($email),
                    'phone' => Encryption::encrypt($phone),
                    'gender' => $gender,
                    'avatar_path' => $avatarPath,
                ]);
            } catch (Exception $_e) {
                // V případě kolize loginu/emailu smažeme nahraný avatar, aby nezůstával na disku
                if ($avatarPath !== null) {
                    ImageService::deleteFile($avatarPath);
                }
                $errors[] = 'Uživatelské jméno nebo e-mail již existuje.';
            }
        }

        if (!empty($errors)) {
            if ($avatarPath !== null) {
                ImageService::deleteFile($avatarPath);
            }
            $this->render('register', [
                'title' => 'Registrace',
                'errors' => $errors,
                'old' => [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'gender' => $gender,
                    'login' => $login,
                ],
            ]);
            return;
        }

        $this->setNotification('success', 'Registrace proběhla úspěšně. Nyní se můžete přihlásit.');
        $this->redirect('/login');
    }

    /**
     * Zabezpečené odhlášení uživatele ze systému.
     * Vyžaduje přihlášení (requireAuth) a platný CSRF token (requireCsrf).
     * Zruší session data a provede regeneraci ID sezení.
     */
    public function logout(): void
    {
        $this->requireAuth();
        $this->requireCsrf();
        unset($_SESSION['user'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        $this->setNotification('success', 'Byli jste úspěšně odhlášeni.');
        $this->redirect('/login');
    }
}
