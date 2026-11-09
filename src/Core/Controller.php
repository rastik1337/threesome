<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\MessageRepo;
use App\Models\Role;

/**
 * Základní kontroler se správou session (timeout 20 min) a autorizací.
 */
abstract class Controller
{
    /**
     * Konstruktor základního kontroleru.
     * Automaticky inicializuje HTTP relaci a kontroluje expiraci nečinnosti.
     */
    public function __construct()
    {
        $this->initSession();
    }

    /**
     * Inicializuje relaci a ověřuje časový limit nečinnosti uživatele (20 minut).
     *
     * Pokud je překročen limit nečinnosti 1 200 sekund, relace je zničena,
     * ID relace je regenerováno proti session fixation a uživatel je přesměrován na přihlášení.
     */
    protected function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Kontrola nečinnosti přihlášeného uživatele (20 minut = 1200 sekund)
        if (isset($_SESSION['user'])) {
            $timeoutSeconds = 20 * 60;
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeoutSeconds)) {
                // Odstranění uživatelských dat z paměti
                unset($_SESSION['user'], $_SESSION['last_activity']);
                // Regenerace ID sezení pro zamezení session fixation
                session_regenerate_id(true);
                $this->setNotification('error', 'Byli jste automaticky odhlášeni z důvodu nečinnosti (20 minut).');
                $this->redirect('/login');
            }
            // Aktualizace časového razítka poslední aktivity uživatele
            $_SESSION['last_activity'] = time();
        }
    }

    /**
     * Uloží jednorázovou flash notifikaci do session.
     *
     * @param string $type Typ zprávy ('success' nebo 'error')
     * @param string $message Text zprávy pro uživatele
     */
    protected function setNotification(string $type, string $message): void
    {
        $_SESSION['notifications'][$type] = $message;
    }

    /**
     * Vyzvedne a jednorázově odstraní uložené flash notifikace ze session (Flash Messages Pattern).
     *
     * @return array<string, string>|null Pole notifikací nebo null, pokud žádné neexistují
     */
    protected function getNotifications(): ?array
    {
        if (!isset($_SESSION['notifications'])) {
            return null;
        }
        $notifications = $_SESSION['notifications'];
        unset($_SESSION['notifications']);
        return $notifications;
    }

    /**
     * Vykreslí zadanou šablonu s doplněním globálních kontextových dat.
     *
     * Automaticky předává přihlášeného uživatele, flash notifikace, CSRF token,
     * skrytý formulářový prvek a počet nepřečtených zpráv pro navigační odznak.
     *
     * @param string $template Název souboru šablony (bez přípony .php)
     * @param array<string, mixed> $data Dodatečná data pro šablonu
     */
    protected function render(string $template, array $data = []): void
    {
        $data['user'] = $_SESSION['user'] ?? null;
        $data['notifications'] = $this->getNotifications();
        $data['csrf_token'] = $this->getCsrfToken();
        $data['csrf_field'] = Csrf::getFormField();
        if (!empty($data['user']['id'])) {
            try {
                $data['unread_messages_count'] = MessageRepo::getIncomingUnreadCount(intval($data['user']['id']));
            } catch (\Throwable) {
                $data['unread_messages_count'] = 0;
            }
        } else {
            $data['unread_messages_count'] = 0;
        }

        View::render($template, $data);
    }

    /**
     * Přesměruje požadavek na zadanou URL a okamžitě ukončí běh skriptu.
     *
     * @param string $url Cílová URL adresa pro přesměrování
     */
    protected function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Vyžaduje přihlášeného uživatele. Nepřihlášený uživatel je přesměrován na přihlášení.
     */
    protected function requireAuth(): void
    {
        if (!isset($_SESSION['user'])) {
            $this->setNotification('error', 'Pro přístup k této stránce se musíte přihlásit.');
            $this->redirect('/login');
        }
    }

    /**
     * Vyžaduje nepřihlášeného uživatele (hosta). Přihlášený uživatel je přesměrován na úvodní stránku.
     */
    protected function requireGuest(): void
    {
        if (isset($_SESSION['user'])) {
            $this->redirect('/');
        }
    }

    /**
     * Vrátí aktuální kryptograficky bezpečný CSRF token ze session.
     *
     * @return string 64místný hexadecimální CSRF token
     */
    protected function getCsrfToken(): string
    {
        return Csrf::getToken();
    }

    /**
     * Ověří přítomnost a platnost CSRF tokenu z POST dat nebo HTTP hlavičky (X-CSRF-Token).
     *
     * @return bool True, pokud je token platný, jinak false
     */
    protected function validateCsrf(): bool
    {
        $token = $_POST['csrf_token']
            ?? $_POST['_csrf']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? $_SERVER['HTTP_X_XSRF_TOKEN']
            ?? null;

        if (!is_string($token)) {
            return false;
        }

        return Csrf::validate($token);
    }

    /**
     * Vyžaduje platný CSRF token. Pokud token chybí nebo je neplatný,
     * požadavek je zamítnut se stavovým kódem 403 Forbidden.
     * Rozlišuje standardní HTML odpověď a asynchronní AJAX JSON odpověď.
     */
    protected function requireCsrf(): void
    {
        if (!$this->validateCsrf()) {
            http_response_code(403);

            // Detekce asynchronního AJAX volání (např. fetch s hlavičkou X-Requested-With nebo JSON)
            $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['error' => 'Neplatný nebo chybějící CSRF token.']);
                exit;
            }

            $this->setNotification('error', 'Neplatný bezpečnostní token (CSRF). Požadavek byl zamítnut.');
            echo '403 Zakázáno: Neplatný nebo chybějící bezpečnostní token (CSRF).';
            exit;
        }
    }

    /**
     * Vyžaduje přihlášeného uživatele s administrátorskou rolí (RBAC).
     * Běžný uživatel bez role admin je přesměrován na domovskou stránku.
     */
    protected function requireAdmin(): void
    {
        $this->requireAuth();

        $role = $_SESSION['user']['role'] ?? null;
        $roleStr = $role instanceof Role ? $role->value : (is_string($role) ? strtolower($role) : '');

        if ($roleStr !== Role::Admin->value) {
            $this->setNotification('error', 'Nemáte oprávnění pro přístup do administrace.');
            $this->redirect('/');
        }
    }
}
