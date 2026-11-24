<?php

declare(strict_types=1);

namespace App\Models;

use DateTime;

/**
 * Doménová entita reprezentující uživatelský účet v systému.
 *
 * Obsahuje dešifrované osobní údaje uživatele (jméno, příjmení, e-mail, telefon)
 * a typované výčty Gender a Role.
 */
class User
{
    public readonly int $user_id;
    public string $login;
    public string $password;
    public string $first_name;
    public string $last_name;
    public string $email;
    public string $phone;
    public Gender $gender;
    public Role $role;
    public ?string $avatar_path;
    public readonly DateTime $created_at;

    /**
     * Konstruktor entity User.
     *
     * @param int $id ID uživatele
     * @param string $login Přihlašovací jméno
     * @param string $password Bcrypt hash hesla
     * @param string $first_name Křestní jméno
     * @param string $last_name Příjmení
     * @param string $email E-mailová adresa
     * @param string $phone Telefonní číslo
     * @param Gender $gender Pohlaví
     * @param Role $role Uživatelská role
     * @param DateTime $created_at Čas vytvoření
     * @param string|null $avatar_path Cesta k avataru
     */
    public function __construct(int $id, string $login, string $password, string $first_name, string $last_name, string $email, string $phone, Gender $gender, Role $role, DateTime $created_at, ?string $avatar_path = null)
    {
        $this->user_id = $id;
        $this->login = $login;
        $this->password = $password;
        $this->first_name = $first_name;
        $this->last_name = $last_name;
        $this->email = $email;
        $this->phone = $phone;
        $this->gender = $gender;
        $this->role = $role;
        $this->created_at = $created_at;
        $this->avatar_path = $avatar_path;
    }

    /**
     * Vrátí formátované celé jméno uživatele ("Jméno Příjmení"),
     * případně fallback na "@login", pokud jméno není nastaveno.
     */
    public function getDisplayName(): string
    {
        $fullName = trim($this->first_name . ' ' . $this->last_name);
        if ($fullName !== '') {
            return $fullName;
        }
        return '@' . $this->login;
    }
}
