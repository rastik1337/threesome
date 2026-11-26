<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Encryption;
use App\Models\MessageRepo;
use App\Models\UserRepo;
use Throwable;

/**
 * Kontroler pro interní šifrovanou poštovní schránku (Mailbox).
 *
 * Implementuje interní komunikační systém mezi uživateli aplikace:
 * - Přehled doručených a odeslaných zpráv s end-to-end dešifrováním obsahu.
 * - Odesílání nových zpráv adresovaných přihlašovacím jménem (loginem) příjemce.
 * - Šifrování předmětu a těla zprávy v databázi pomocí AES-256-CBC.
 * - Označování zpráv za přečtené s ochranou proti manipulaci cizí pošty.
 * - AJAX endpoint pro periodické dotazování na počet nepřečtených zpráv (live polling).
 */
class MailboxController extends Controller
{
    /**
     * Zobrazí poštovní schránku přihlášeného uživatele (příchozí a odeslané zprávy).
     * Vyžaduje přihlášení (requireAuth).
     */
    public function inbox(): void
    {
        $this->requireAuth();

        $userId = intval($_SESSION["user"]["id"]);

        try {
            $incoming = MessageRepo::getIncomingAll($userId);
            $outgoing = MessageRepo::getOutgoingAll($userId);

            // Připojení historie vlákna (threads) ke zprávám pro kompletní zobrazení konverzace
            foreach ($incoming as &$msg) {
                $msgId = intval($msg['message_id'] ?? $msg['id'] ?? 0);
                $msg['thread'] = $msgId > 0 ? MessageRepo::getThread($msgId) : [];
            }
            unset($msg);

            foreach ($outgoing as &$msg) {
                $msgId = intval($msg['message_id'] ?? $msg['id'] ?? 0);
                $msg['thread'] = $msgId > 0 ? MessageRepo::getThread($msgId) : [];
            }
            unset($msg);
        } catch (Throwable) {
            $this->setNotification("error", "Nepodařilo se načíst zprávy. Zkuste to prosím později.");
            $incoming = [];
            $outgoing = [];
        }

        $this->render("inbox", [
            "title" => "Poštovní schránka",
            "incoming" => $incoming,
            "outgoing" => $outgoing,
        ]);
    }

    /**
     * Vrátí seznam ostatních registrovaných uživatelů pro našeptávač příjemců.
     *
     * @param int $currentUserId ID přihlášeného uživatele
     * @return array<int, array{login: string, name: string}>
     */
    private function getRecipientsList(int $currentUserId): array
    {
        $allUsers = UserRepo::getAll();
        $recipients = [];
        foreach ($allUsers as $u) {
            if ($u->user_id === $currentUserId) {
                continue;
            }
            $recipients[] = [
                'login' => $u->login,
                'name' => $u->getDisplayName(),
            ];
        }
        return $recipients;
    }

    /**
     * Zobrazí formulář pro vytvoření a odeslání nové interní zprávy.
     * Vyžaduje přihlášení (requireAuth).
     */
    public function compose(): void
    {
        $this->requireAuth();
        $userId = intval($_SESSION["user"]["id"]);

        $replyToId = isset($_GET['reply_to_id']) && is_numeric($_GET['reply_to_id']) ? intval($_GET['reply_to_id']) : null;
        $parentMessage = null;
        if ($replyToId !== null) {
            try {
                $parentMessage = MessageRepo::getById($replyToId);
            } catch (Throwable) {
                $parentMessage = null;
            }
        }

        $this->render("compose", [
            "title" => "Nová zpráva",
            "recipients" => $this->getRecipientsList($userId),
            "reply_to_id" => $replyToId,
            "parent_message" => $parentMessage,
        ]);
    }

    /**
     * Asynchronní AJAX JSON endpoint pro periodický polling počtu nepřečtených zpráv.
     * Využívá se skriptem v layout.php pro aktualizaci odznaku a zobrazení toast notifikací.
     */
    public function unreadCount(): void
    {
        $this->requireAuth();

        $userId = intval($_SESSION["user"]["id"]);
        $count = 0;

        try {
            $count = MessageRepo::getIncomingUnreadCount($userId);
        } catch (Throwable) {
        }

        header("Content-Type: application/json");
        echo json_encode(["count" => $count]);
        exit;
    }

    /**
     * Zpracuje odeslání nové zprávy se zašifrováním předmětu i těla šifrou AES-256-CBC.
     * Vyžaduje přihlášení (requireAuth) a platný CSRF token (requireCsrf).
     */
    public function send(): void
    {
        $this->requireAuth();
        $this->requireCsrf();

        $userId = intval($_SESSION["user"]["id"]);
        $targetLogin = ltrim(trim((string) ($_POST["target_login"] ?? "")), '@');
        $subject = trim((string) ($_POST["subject"] ?? ""));
        $body = trim((string) ($_POST["body"] ?? ""));
        $replyToId = isset($_POST["reply_to_id"]) && is_numeric($_POST["reply_to_id"]) && intval($_POST["reply_to_id"]) > 0
            ? intval($_POST["reply_to_id"])
            : null;

        $errors = [];
        $target = UserRepo::getByLogin($targetLogin);
        if (!$target) {
            $errors[] = "Uživatel neexistuje.";
        } elseif ($target->user_id === $userId) {
            $errors[] = "Nemůžete poslat zprávu sami sobě.";
        }

        if (strlen($subject) > 255) {
            $errors[] = "Předmět zprávy může mít maximálně 255 znaků.";
        }

        if ($body === "") {
            $errors[] = "Vyplňte text zprávy.";
        } elseif (strlen($body) > 10000) {
            $errors[] = "Text zprávy je příliš dlouhý (maximum je 10 000 znaků).";
        }

        if (!empty($errors)) {
            $parentMessage = $replyToId !== null ? MessageRepo::getById($replyToId) : null;
            $this->render("compose", [
                "title" => "Nová zpráva",
                "errors" => $errors,
                "recipients" => $this->getRecipientsList($userId),
                "reply_to_id" => $replyToId,
                "parent_message" => $parentMessage,
                "old" => [
                    "target_login" => $targetLogin,
                    "subject" => $subject,
                    "body" => $body,
                    "reply_to_id" => $replyToId,
                ],
            ]);
            return;
        }

        try {
            // Šifrování předmětu i těla zprávy přes AES-256-CBC s náhodným IV před uložením do DB
            MessageRepo::create([
                "source_id" => $userId,
                "target_id" => $target->user_id,
                "subject" => $subject !== "" ? Encryption::encrypt($subject) : null,
                "body" => Encryption::encrypt($body),
                "reply_to_id" => $replyToId,
            ]);
        } catch (Throwable) {
            $parentMessage = $replyToId !== null ? MessageRepo::getById($replyToId) : null;
            $this->render("compose", [
                "title" => "Nová zpráva",
                "errors" => ["Nastala chyba při odesílání zprávy. Zkuste to prosím znovu."],
                "recipients" => $this->getRecipientsList($userId),
                "reply_to_id" => $replyToId,
                "parent_message" => $parentMessage,
                "old" => [
                    "target_login" => $targetLogin,
                    "subject" => $subject,
                    "body" => $body,
                    "reply_to_id" => $replyToId,
                ],
            ]);
            return;
        }

        $this->setNotification("success", "Zpráva byla úspěšně odeslána.");
        $this->redirect("/mailbox");
    }

    /**
     * Označí zprávu za přečtenou.
     * Z bezpečnostních důvodů může zprávu označit za přečtenou pouze její skutečný adresát.
     */
    public function markAsRead(): void
    {
        $this->requireAuth();
        $this->requireCsrf();

        $userId = intval($_SESSION["user"]["id"]);
        $messageId = intval($_POST["message_id"] ?? 0);

        try {
            MessageRepo::setIsRead($messageId, $userId);
            $this->setNotification("success", "Zpráva byla označena jako přečtená.");
        } catch (Throwable) {
            $this->setNotification("error", "Nepodařilo se označit zprávu jako přečtenou.");
        }

        $this->redirect("/mailbox");
    }
}
