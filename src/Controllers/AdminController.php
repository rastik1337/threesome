<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserRepo;
use App\Models\Role;
use App\Models\Gender;
use Throwable;

/**
 * Administrační kontroler pro správu uživatelských účtů a řízení přístupu (RBAC).
 *
 * Umožňuje výhradně přihlášeným uživatelům s rolí 'admin' prohlížet kompletní
 * seznam registrovaných uživatelů, editovat jejich osobní údaje a měnit jejich
 * uživatelskou roli (user / admin). Obsahuje bezpečnostní pojistku zamezující
 * odebrání role správce jedinému administrátorovi v systému.
 */
class AdminController extends Controller
{
    /**
     * Zobrazí seznam všech registrovaných uživatelů v systému.
     * Vyžaduje oprávnění administrátora (requireAdmin).
     */
    public function index(): void
    {
        $this->requireAdmin();
        $users = UserRepo::getAll();

        $this->render('admin_users', [
            'title' => 'Správa uživatelů',
            'users' => $users,
        ]);
    }

    /**
     * Zobrazí editační formulář pro konkrétního uživatele dle ID zadaného v URL parametru.
     * Vyžaduje oprávnění administrátora (requireAdmin).
     */
    public function edit(): void
    {
        $this->requireAdmin();
        $rawId = $_GET['id'] ?? null;
        $id = filter_var($rawId, FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            $this->setNotification('error', 'Neplatné ID uživatele.');
            $this->redirect('/admin/users');
        }

        $targetUser = UserRepo::getById((int) $id);
        if ($targetUser === null) {
            $this->setNotification('error', 'Uživatel nebyl nalezen.');
            $this->redirect('/admin/users');
        }
        $adminCount = 0;
        foreach (UserRepo::getAll() as $u) {
            if ($u->role === Role::Admin) {
                $adminCount++;
            }
        }
        $isSoleAdmin = ($targetUser->role === Role::Admin && $adminCount <= 1);

        $this->render('admin_user_edit', [
            'title' => 'Úprava uživatele',
            'targetUser' => $targetUser,
            'isSoleAdmin' => $isSoleAdmin,
            'old' => [
                'user_id' => $targetUser->user_id,
                'first_name' => $targetUser->first_name,
                'last_name' => $targetUser->last_name,
                'email' => $targetUser->email,
                'phone' => $targetUser->phone,
                'gender' => $targetUser->gender->value,
                'role' => $targetUser->role->value,
            ],
            'errors' => [],
        ]);
    }

    /**
     * Zpracuje aktualizaci údajů, hesla a role vybraného uživatele administrátorem.
     * Vyžaduje administrátorské oprávnění (requireAdmin) a platný CSRF token (requireCsrf).
     */
    public function update(): void
    {
        $this->requireAdmin();
        $this->requireCsrf();

        $rawId = $_POST['user_id'] ?? $_POST['id'] ?? $_GET['id'] ?? null;
        $id = filter_var($rawId, FILTER_VALIDATE_INT);

        if ($id === false || $id === null || $id <= 0) {
            $this->setNotification('error', 'Neplatné ID uživatele.');
            $this->redirect('/admin/users');
        }

        $targetUser = UserRepo::getById((int) $id);
        if ($targetUser === null) {
            $this->setNotification('error', 'Uživatel nebyl nalezen.');
            $this->redirect('/admin/users');
        }
        $adminCount = 0;
        foreach (UserRepo::getAll() as $u) {
            if ($u->role === Role::Admin) {
                $adminCount++;
            }
        }
        $isSoleAdmin = ($targetUser->role === Role::Admin && $adminCount <= 1);

        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $role = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';

        $errors = [];

        if ($firstName === '' || mb_strlen($firstName) < 2) {
            $errors[] = 'Jméno je povinné a musí mít alespoň 2 znaky.';
        }

        if ($lastName === '' || mb_strlen($lastName) < 2) {
            $errors[] = 'Příjmení je povinné a musí mít alespoň 2 znaky.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Zadejte platný formát e-mailové adresy.';
        } else {
            foreach (UserRepo::getAll() as $otherUser) {
                if ($otherUser->user_id !== (int) $id && strcasecmp($otherUser->email, $email) === 0) {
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

        if (!in_array($role, ['user', 'admin'], true)) {
            $errors[] = 'Vyberte platnou uživatelskou roli.';
        }

        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Heslo musí mít alespoň 8 znaků.';
        }

        // POJISTKA PROTI ZAMKNUTÍ POSLEDNÍHO SPRÁVCE (Sole Admin Demotion Guard)
        if ($targetUser->role === Role::Admin && $role !== 'admin') {
            if ($adminCount <= 1) {
                $this->setNotification('error', 'Nelze odebrat roli administrátora jedinému správci v systému.');
                $this->redirect('/admin/users/edit?id=' . $id);
            }
        }
        if (!empty($errors)) {
            $this->render('admin_user_edit', [
                'title' => 'Úprava uživatele',
                'errors' => $errors,
                'old' => [
                    'user_id' => $id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'phone' => $phone,
                    'gender' => $gender,
                    'role' => $role,
                ],
                'targetUser' => $targetUser,
                'isSoleAdmin' => $isSoleAdmin,
            ]);
            return;
        }

        $updateData = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'gender' => $gender,
            'role' => $role,
        ];

        if ($password !== '') {
            $updateData['password'] = $password;
        }

        UserRepo::update((int) $id, $updateData);

        // Synchronizace session, pokud administrátor upravil svůj vlastní účet
        if ((int) $id === (int) ($_SESSION['user']['id'] ?? 0)) {
            $refreshed = UserRepo::getById((int) $id);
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
        }

        $this->setNotification('success', 'Uživatel byl úspěšně upraven.');
        $this->redirect('/admin/users/edit?id=' . $id);
    }
}
