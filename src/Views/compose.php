<?php

declare(strict_types=1);

/**
 * @@var array{id: int, login: string, role: string}|null $user
 * @var array<string, string>|null $notifications
 * @var list<string>|null $errors
 * @var array{target_login?: string, subject?: string, body?: string}|null $old
 * @var string|null $csrf_field Skrytý input s CSRF tokenem
 */

$prefillTargetLogin = (string) ($old['target_login'] ?? $_GET['target_login'] ?? $_GET['to'] ?? '');
if ($prefillTargetLogin === '' && !empty($_GET['target_id'])) {
    $tUser = \App\Models\UserRepo::getById((int) $_GET['target_id']);
    if ($tUser) {
        $prefillTargetLogin = $tUser->login;
    }
}
$prefillTargetLogin = htmlspecialchars($prefillTargetLogin);
$prefillSubject = htmlspecialchars((string) ($old['subject'] ?? $_GET['subject'] ?? ''));
$prefillBody = htmlspecialchars((string) ($old['body'] ?? ''));
$currentLogin = (string) ($user['login'] ?? '');

$replyToId = !empty($reply_to_id) ? (int) $reply_to_id : (!empty($_GET['reply_to_id']) ? (int) $_GET['reply_to_id'] : (!empty($old['reply_to_id']) ? (int) $old['reply_to_id'] : null));
$parentMessage = $parent_message ?? ($replyToId ? \App\Models\MessageRepo::getById($replyToId) : null);
if ($parentMessage) {
    if ($prefillSubject === '' && !empty($parentMessage->subject)) {
        $parentSubj = $parentMessage->subject;
        $prefillSubject = htmlspecialchars(str_starts_with(strtolower($parentSubj), 're:') ? $parentSubj : 'Re: ' . $parentSubj);
    }
    if ($prefillTargetLogin === '') {
        $currentUid = intval($user['id'] ?? 0);
        $replyUserId = ($parentMessage->target_id === $currentUid) ? $parentMessage->source_id : $parentMessage->target_id;
        $replyU = \App\Models\UserRepo::getById($replyUserId);
        if ($replyU) {
            $prefillTargetLogin = htmlspecialchars($replyU->login);
        }
    }
}
?>

<div class="max-w-4xl mx-auto my-3 sm:my-6 bg-white rounded-2xl shadow-sm border border-zinc-200 overflow-hidden">

        <div class="p-4 sm:p-6 border-b border-zinc-100 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-red-50 text-red-600 flex items-center justify-center shrink-0 border border-red-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 tracking-tight">Nová zpráva</h1>
                <p class="text-xs text-zinc-500">Odešlete interní zprávu jinému uživateli</p>
            </div>
        </div>

        <a href="/mailbox" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-600 hover:text-zinc-900 bg-zinc-100 hover:bg-zinc-200 px-3.5 py-1.5 rounded-full transition shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Zpět do schránky
        </a>
    </div>

        <?php if (!empty($errors)): ?>
        <div class="m-5 mb-0 p-3.5 rounded-xl bg-red-50 border border-red-200">
            <div class="text-xs font-bold text-red-800 uppercase tracking-wider mb-1">Chyba při odesílání zprávy:</div>
            <ul class="text-red-700 text-xs list-disc list-inside space-y-0.5">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

        <?php if ($parentMessage): 
        $parentAuthor = \App\Models\UserRepo::getById($parentMessage->source_id);
        $parentAuthorName = $parentAuthor ? $parentAuthor->getDisplayName() : ('@' . ($parentAuthor->login ?? ''));
    ?>
        <div class="mx-5 mt-4 p-3.5 rounded-xl bg-zinc-50 border border-zinc-200">
            <div class="flex items-center gap-1.5 text-xs font-bold text-zinc-600 mb-1">
                <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                </svg>
                Odpověď na zprávu od <span class="text-zinc-800"><?= htmlspecialchars($parentAuthorName) ?></span>:
            </div>
            <?php if (!empty($parentMessage->subject)): ?>
                <div class="text-xs font-semibold text-zinc-700 mb-1">Předmět: <?= htmlspecialchars($parentMessage->subject) ?></div>
            <?php endif; ?>
            <div class="text-xs text-zinc-600 bg-white p-2.5 rounded-lg border border-zinc-200 line-clamp-4 whitespace-pre-line leading-relaxed"><?= nl2br(htmlspecialchars($parentMessage->body)) ?></div>
        </div>
    <?php endif; ?>

        <form id="sendMessageForm" method="POST" action="/mailbox/send" novalidate class="p-5 sm:p-6 space-y-4">
        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
        <?php if ($replyToId): ?>
            <input type="hidden" name="reply_to_id" value="<?= htmlspecialchars((string) $replyToId) ?>">
        <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
            
                        <div class="flex flex-col h-full">
                <label for="body" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">
                    Text zprávy: <span class="text-red-600">*</span>
                </label>
                <textarea id="body" 
                          name="body" 
                          rows="6" 
                          required 
                          placeholder="Sem napište obsah vaší zprávy..."
                          class="w-full flex-1 min-h-[140px] px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors resize-none"><?= $prefillBody ?></textarea>
                <div id="bodyError" class="text-red-600 text-xs mt-1 empty:hidden"></div>
            </div>

                        <div class="space-y-4">
                                <div class="relative">
                    <label for="target_login" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">
                        Příjemce (uživatelské jméno / login): <span class="text-red-600">*</span>
                    </label>
                    <div class="relative">
                        <input type="text" 
                               id="target_login" 
                               name="target_login" 
                               required 
                               value="<?= $prefillTargetLogin ?>"
                               placeholder="např. novak"
                               autocomplete="off"
                               class="w-full px-3.5 py-2 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                                                <div id="recipientsDropdown" class="absolute left-0 right-0 top-full mt-1 bg-white rounded-xl shadow-lg border border-zinc-200 z-30 max-h-48 overflow-y-auto hidden"></div>
                    </div>
                    <div id="recipientHint" class="text-xs text-emerald-600 font-medium mt-1 empty:hidden"></div>
                    <div id="targetLoginError" class="text-red-600 text-xs mt-1 empty:hidden"></div>
                </div>

                                <div>
                    <label for="subject" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">
                        Předmět zprávy <span class="text-zinc-400 font-normal lowercase">(volitelné)</span>:
                    </label>
                    <input type="text" 
                           id="subject" 
                           name="subject" 
                           value="<?= $prefillSubject ?>"
                           placeholder="např. Dotaz k fotografii"
                           maxlength="255"
                           class="w-full px-3.5 py-2 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                    <div id="subjectError" class="text-red-600 text-xs mt-1 empty:hidden"></div>
                </div>
            </div>

        </div>

                <div class="pt-3 border-t border-zinc-100 flex flex-col sm:flex-row items-center justify-between gap-3">
            <a href="/mailbox" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-semibold text-zinc-600 hover:text-zinc-900 bg-zinc-100 hover:bg-zinc-200 rounded-full transition">
                &larr; Zrušit
            </a>
            <button type="submit" 
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full shadow-sm text-xs font-semibold text-white bg-red-600 hover:bg-red-700 active:bg-red-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
                Odeslat zprávu
            </button>
        </div>

    </form>

</div>

<script>
    (function() {
        const form = document.getElementById('sendMessageForm');
        const currentLogin = <?= json_encode($currentLogin) ?>.toLowerCase();
        const recipientsData = <?= json_encode($recipients ?? []) ?>;
        const hintEl = document.getElementById('recipientHint');
        const targetInput = document.getElementById('target_login');
        const dropdown = document.getElementById('recipientsDropdown');
        let selectedIndex = -1;

        function updateRecipientHint(val) {
            if (!hintEl) return;
            const cleanVal = (val || '').trim().replace(/^@/, '').toLowerCase();
            if (!cleanVal) {
                hintEl.textContent = '';
                return;
            }
            const found = recipientsData.find(r => r.login.toLowerCase() === cleanVal);
            if (found) {
                hintEl.textContent = 'Adresát: ' + found.name + ' (@' + found.login + ')';
            } else {
                hintEl.textContent = '';
            }
        }

        function filterRecipients(query) {
            const clean = (query || '').trim().replace(/^@/, '').toLowerCase();
            if (!clean) {
                return recipientsData;
            }
            return recipientsData.filter(r => 
                r.login.toLowerCase().includes(clean) || 
                r.name.toLowerCase().includes(clean)
            );
        }

        function renderDropdown(items) {
            if (!dropdown) return;
            if (!items || items.length === 0) {
                dropdown.innerHTML = '<div class="p-3 text-xs text-zinc-400 text-center">Žádný uživatel nenalezen</div>';
                dropdown.classList.remove('hidden');
                return;
            }

            dropdown.innerHTML = '';
            items.forEach((item, idx) => {
                const row = document.createElement('div');
                row.className = 'flex items-center gap-2.5 px-3 py-2 hover:bg-zinc-100 cursor-pointer transition select-none dropdown-item' + (idx === selectedIndex ? ' bg-zinc-100' : '');
                row.dataset.login = item.login;

                const initial = item.name ? item.name.charAt(0).toUpperCase() : item.login.charAt(0).toUpperCase();

                row.innerHTML = `
                    <div class="w-7 h-7 rounded-full bg-red-100 text-red-700 font-bold text-xs flex items-center justify-center shrink-0 uppercase">
                        ${escapeHtml(initial)}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="text-xs font-semibold text-zinc-900 truncate">${escapeHtml(item.name)}</div>
                        <div class="text-[11px] text-zinc-500 truncate">@${escapeHtml(item.login)}</div>
                    </div>
                `;

                row.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    selectRecipient(item.login);
                });

                dropdown.appendChild(row);
            });
            dropdown.classList.remove('hidden');
        }

        function escapeHtml(str) {
            if (!str) return '';
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
            return String(str).replace(/[&<>"']/g, m => map[m]);
        }

        function selectRecipient(login) {
            targetInput.value = login;
            closeDropdown();
            validateSingle('target_login');
            updateRecipientHint(login);
            document.getElementById('subject')?.focus();
        }

        function openDropdown() {
            const items = filterRecipients(targetInput.value);
            selectedIndex = -1;
            renderDropdown(items);
        }

        function closeDropdown() {
            if (dropdown) {
                dropdown.classList.add('hidden');
                selectedIndex = -1;
            }
        }

        if (targetInput && dropdown) {
            targetInput.addEventListener('focus', () => {
                openDropdown();
            });

            targetInput.addEventListener('input', () => {
                openDropdown();
            });

            targetInput.addEventListener('keydown', (e) => {
                if (dropdown.classList.contains('hidden')) {
                    if (e.key === 'ArrowDown') {
                        openDropdown();
                        e.preventDefault();
                    }
                    return;
                }

                const items = dropdown.querySelectorAll('.dropdown-item');
                if (items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex + 1) % items.length;
                    highlightItem(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    selectedIndex = (selectedIndex - 1 + items.length) % items.length;
                    highlightItem(items);
                } else if (e.key === 'Enter') {
                    if (selectedIndex >= 0 && selectedIndex < items.length) {
                        e.preventDefault();
                        selectRecipient(items[selectedIndex].dataset.login);
                    }
                } else if (e.key === 'Escape') {
                    closeDropdown();
                }
            });

            function highlightItem(items) {
                items.forEach((it, idx) => {
                    if (idx === selectedIndex) {
                        it.classList.add('bg-zinc-100');
                        it.scrollIntoView({ block: 'nearest' });
                    } else {
                        it.classList.remove('bg-zinc-100');
                    }
                });
            }

            document.addEventListener('click', (e) => {
                if (!targetInput.contains(e.target) && !dropdown.contains(e.target)) {
                    closeDropdown();
                }
            });
        }

        const fields = {
            target_login: {
                input: document.getElementById('target_login'),
                error: document.getElementById('targetLoginError'),
                validate: (val) => {
                    const trimmed = val.trim();
                    if (!trimmed) {
                        return 'Zadejte přihlašovací jméno příjemce.';
                    }
                    const clean = trimmed.replace(/^@/, '').toLowerCase();
                    if (currentLogin && clean === currentLogin) {
                        return 'Nemůžete poslat zprávu sami sobě.';
                    }
                    return '';
                }
            },
            subject: {
                input: document.getElementById('subject'),
                error: document.getElementById('subjectError'),
                validate: (val) => {
                    if (val.trim().length > 255) {
                        return 'Předmět zprávy může mít maximálně 255 znaků.';
                    }
                    return '';
                }
            },
            body: {
                input: document.getElementById('body'),
                error: document.getElementById('bodyError'),
                validate: (val) => {
                    if (!val.trim()) {
                        return 'Napište text zprávy.';
                    }
                    return '';
                }
            }
        };

        function validateSingle(key) {
            const item = fields[key];
            const val = item.input.value;
            const msg = item.validate(val);
            item.error.textContent = msg;

            if (msg) {
                item.input.classList.add('!border-red-500', 'focus:!ring-red-400');
                item.input.classList.remove('border-zinc-300', 'focus:ring-red-500');
                return false;
            } else {
                item.input.classList.remove('!border-red-500', 'focus:!ring-rose-400', 'focus:!ring-red-400');
                item.input.classList.add('border-zinc-300', 'focus:ring-red-500');
                return true;
            }
        }

        Object.keys(fields).forEach((key) => {
            const input = fields[key].input;
            input.addEventListener('blur', () => {
                validateSingle(key);
            });
            input.addEventListener('input', () => {
                validateSingle(key);
                if (key === 'target_login') {
                    updateRecipientHint(input.value);
                }
            });
            input.addEventListener('change', () => {
                if (key === 'target_login') {
                    validateSingle(key);
                    updateRecipientHint(input.value);
                }
            });
        });
        updateRecipientHint(fields.target_login.input.value);

        form.addEventListener('submit', (e) => {
            let formValid = true;
            let firstInvalid = null;

            Object.keys(fields).forEach((key) => {
                const isOk = validateSingle(key);
                if (!isOk) {
                    formValid = false;
                    firstInvalid ??= fields[key].input;
                }
            });

            if (!formValid) {
                e.preventDefault();
                if (firstInvalid) {
                    firstInvalid.focus();
                }
            }
        });
    })();
</script>
