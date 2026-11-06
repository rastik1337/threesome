<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Encryption;
use DateTime;

/**
 * Repozitář pro správu uživatelů v databázi PostgreSQL.
 *
 * Zajišťuje vytváření nových uživatelů, jejich vyhledávání podle ID či loginu,
 * a aktualizaci údajů. Automaticky šifruje citlivé osobní údaje podléhající GDPR
 * (jméno, příjmení, e-mail, telefon) šifrou AES-256-CBC a hašuje hesla algoritmem Bcrypt.
 *
 */
class UserRepo
{
    /**
     * Vloží nového uživatele do databáze.
     *
     * @param array<string, mixed> $user Data uživatele připravená k uložení
     */
    public static function create(array $user): void
    {
        Database::getStatement(
            "INSERT INTO users (login, password, first_name, last_name, email, phone, gender, avatar_path)
            VALUES (:login, :password, :first_name, :last_name, :email, :phone, :gender, :avatar_path)",
            $user,
        );
    }

    /**
     * Zkontroluje, zda existuje uživatel se zadaným ID.
     *
     * @param int $id ID uživatele
     * @return bool True, pokud uživatel existuje, jinak false
     */
    public static function exists(int $id): bool
    {
        $arr = Database::getStatement(
            "SELECT 1 FROM users WHERE user_id = :id",
            ['id' => $id],
        )->fetch();

        return !empty($arr);
    }

    /**
     * Zkontroluje existenci loginu s výjimkou konkrétního uživatelského ID (při změně loginu).
     *
     * @param string $login Uživatelské jméno
     * @param int $excludeUserId ID uživatele k vynechání
     * @return bool True, pokud login již existuje u jiného uživatele
     */
    public static function existsLoginExcept(string $login, int $excludeUserId): bool
    {
        $arr = Database::getStatement(
            "SELECT 1 FROM users WHERE login = :login AND user_id != :exclude_id",
            ['login' => $login, 'exclude_id' => $excludeUserId],
        )->fetch();

        return !empty($arr);
    }

    /**
     * Vyhledá uživatele podle loginu a vrátí dešifrovanou entitu User.
     *
     * @param string $login Přihlašovací jméno
     * @return User|null Entita uživatele nebo null
     */
    public static function getByLogin(string $login): ?User
    {
        $arr = Database::getStatement(
            "SELECT * FROM users WHERE login = :login",
            ['login' => $login],
        )->fetch();

        if (!$arr) {
            return null;
        }

        return self::mapRowToUser($arr);
    }

    /**
     * Vyhledá uživatele podle ID a vrátí dešifrovanou entitu User.
     *
     * @param int $id ID uživatele
     * @return User|null Entita uživatele nebo null
     */
    public static function getById(int $id): ?User
    {
        $arr = Database::getStatement(
            "SELECT * FROM users WHERE user_id = :id",
            ['id' => $id],
        )->fetch();

        if (!$arr) {
            return null;
        }

        return self::mapRowToUser($arr);
    }

    /**
     * Načte všechny uživatele v systému seřazené vzestupně podle ID pro potřeby administrace.
     *
     * @return User[] Pole entit User s dešifrovanými údaji
     */
    public static function getAll(): array
    {
        $rows = Database::getStatement(
            "SELECT * FROM users ORDER BY user_id ASC"
        )->fetchAll();

        $users = [];
        foreach ($rows as $row) {
            $users[] = self::mapRowToUser($row);
        }

        return $users;
    }

    /**
     * Aktualizuje existujícího uživatele podle jeho ID.
     * Citlivé osobní údaje (first_name, last_name, email, phone) jsou automaticky šifrovány šifrou AES-256-CBC.
     * Heslo je automaticky zahashováno algoritmem Bcrypt (pokud je zadáno neprázdné).
     *
     * @param int $id Identifikátor uživatele
     * @param array<string, mixed> $data Asociativní pole hodnot k aktualizaci
     * @return bool Vždy true při úspěšném uložení
     */
    public static function update(int $id, array $data): bool
    {
        $allowedColumns = [
            'login',
            'password',
            'first_name',
            'last_name',
            'email',
            'phone',
            'gender',
            'role',
            'avatar_path',
        ];

        $fields = [];
        $params = ['user_id' => $id];

        foreach ($data as $key => $val) {
            if (!in_array($key, $allowedColumns, true)) {
                continue;
            }
            if (in_array($key, ['first_name', 'last_name', 'email', 'phone'], true)) {
                $fields[] = "{$key} = :{$key}";
                $params[$key] = Encryption::encrypt((string) $val);
            } elseif ($key === 'password') {
                if ($val !== null && (string) $val !== '') {
                    $fields[] = "password = :password";
                    $params['password'] = password_hash((string) $val, PASSWORD_DEFAULT);
                }
            } elseif ($key === 'gender') {
                $fields[] = "gender = :gender";
                if ($val instanceof Gender) {
                    $params['gender'] = $val->value;
                } else {
                    $params['gender'] = Gender::from((string) $val)->value;
                }
            } elseif ($key === 'role') {
                $fields[] = "role = :role";
                if ($val instanceof Role) {
                    $params['role'] = $val->value;
                } else {
                    $params['role'] = Role::from((string) $val)->value;
                }
            } elseif ($key === 'avatar_path') {
                $fields[] = "avatar_path = :avatar_path";
                $params['avatar_path'] = ($val !== null && (string) $val !== '') ? (string) $val : null;
            } elseif ($key === 'login') {
                $fields[] = "login = :login";
                $params['login'] = (string) $val;
            }
        }

        if (empty($fields)) {
            return true;
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE user_id = :user_id";
        Database::getStatement($sql, $params);

        return true;
    }

    /**
     * Převede surový řádek z PostgreSQL databáze na instanci doménové entity User.
     * Provede bezpečné dešifrování GDPR údajů s fallbackem na prázdný řetězec při chybě.
     *
     * @param array<string, mixed> $row Řádek z databáze
     * @return User Instance entity User
     */
    private static function mapRowToUser(array $row): User
    {
        $decryptSafe = static function (?string $val): string {
            if ($val === null || $val === '') {
                return '';
            }
            try {
                $decrypted = @Encryption::decrypt($val);
                if ($decrypted !== false && $decrypted !== null) {
                    return (string) $decrypted;
                }
            } catch (\Throwable) {
                // Return empty string on failure to satisfy non-nullable string typing in User entity
            }
            return '';
        };

        $gender = null;
        if (isset($row['gender'])) {
            $gender = Gender::tryFrom((string) $row['gender']) ?? Gender::Other;
        } else {
            $gender = Gender::Other;
        }

        $role = null;
        if (isset($row['role'])) {
            $role = Role::tryFrom((string) $row['role']) ?? Role::User;
        } else {
            $role = Role::User;
        }

        $createdAt = null;
        if (!empty($row['created_at'])) {
            try {
                $createdAt = new DateTime((string) $row['created_at']);
            } catch (\Throwable) {
                $createdAt = new DateTime();
            }
        } else {
            $createdAt = new DateTime();
        }

        return new User(
            id: intval($row['user_id']),
            login: (string) ($row['login'] ?? ''),
            password: (string) ($row['password'] ?? ''),
            first_name: $decryptSafe($row['first_name'] ?? null),
            last_name: $decryptSafe($row['last_name'] ?? null),
            email: $decryptSafe($row['email'] ?? null),
            phone: $decryptSafe($row['phone'] ?? null),
            gender: $gender,
            role: $role,
            created_at: $createdAt,
            avatar_path: $row['avatar_path'] ?? null,
        );
    }
}
