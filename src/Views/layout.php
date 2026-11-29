<?php

/**
 * @@var array{id: int, login: string, role: string}|null $user
 * @var string $content Vygenerovaný obsah vnořené šablony
 * @var string|null $title Titulek stránky
 * @var string|null $csrf_token Řetězec CSRF tokenu
 * @var string|null $csrf_field Skrytý formulářový input s CSRF tokenem
 * @var array<string, string>|null $notifications Flash hlášení
 * @var int|null $unread_messages_count Počet nepřečtených zpráv pro odznak
 */
?>
<!DOCTYPE html>
<html lang="cs" class="h-full bg-zinc-50">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrf_token ?? \App\Core\Csrf::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($title ?? 'Aplikace') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html {
            font-size: 125%;
        }
    </style>
</head>

<body class="min-h-full flex flex-col font-sans text-zinc-900 bg-zinc-50 antialiased">
        <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-zinc-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3 sm:gap-6">
                <a href="/" class="flex items-center gap-2 group shrink-0">
                    <span class="w-9 h-9 rounded-full bg-red-600 text-white flex items-center justify-center font-bold text-lg shadow-sm group-hover:bg-red-700 transition-colors">
                        P
                    </span>
                    <span class="font-bold text-lg sm:text-xl tracking-tight text-zinc-900">
                        Gallery
                    </span>
                </a>

                <nav class="flex items-center gap-1 sm:gap-2">
                    <a href="/" class="px-3.5 py-1.5 rounded-full text-sm font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900 transition-colors">
                        Úvod
                    </a>
                    <?php if (!empty($user)): ?>
                        <a href="/profile" class="px-3.5 py-1.5 rounded-full text-sm font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900 transition-colors">
                            Profil
                        </a>
                        <a href="/mailbox" class="relative inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-sm font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900 transition-colors">
                            <span>Zprávy</span>
                            <span id="navUnreadBadge" class="<?= ($unread_messages_count ?? 0) > 0 ? '' : 'hidden' ?> inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-bold leading-none text-white bg-red-600 rounded-full">
                                <?= intval($unread_messages_count ?? 0) ?>
                            </span>
                        </a>
                        <?php if (($user['role'] ?? '') === 'admin' || ($user['role'] ?? null) === \App\Models\Role::Admin): ?>
                            <a href="/admin/users" class="px-3.5 py-1.5 rounded-full text-sm font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900 transition-colors">
                                Administrace
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>
            </div>

                        <div class="flex items-center gap-2 shrink-0">
                <?php if (!empty($user)): ?>
                    <div class="hidden sm:flex items-center gap-2 pr-1">
                        <div class="w-6 h-6 rounded-full bg-zinc-800 text-white font-bold text-[10px] flex items-center justify-center shrink-0 uppercase">
                            <?= htmlspecialchars(mb_substr($user['login'] ?? 'U', 0, 1)) ?>
                        </div>
                        <span class="text-xs font-semibold text-zinc-800">
                            @<?= htmlspecialchars($user['login'] ?? '') ?>
                        </span>
                    </div>
                    <form action="/logout" method="POST" class="inline">
                        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
                        <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-semibold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 transition-colors cursor-pointer">
                            Odhlásit se
                        </button>
                    </form>
                <?php else: ?>
                    <a href="/login" class="px-4 py-2 rounded-full text-sm font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-900 transition-colors">
                        Přihlášení
                    </a>
                    <a href="/register" class="px-4 py-2 rounded-full text-sm font-semibold text-white bg-red-600 hover:bg-red-700 transition-colors shadow-sm">
                        Registrace
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

        <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 pt-4">
        <?php if (!empty($notifications['success'])): ?>
            <div class="border border-emerald-200 bg-emerald-50 text-emerald-800 p-3.5 rounded-xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span><?= htmlspecialchars($notifications['success']) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($notifications['error'])): ?>
            <div class="border border-red-200 bg-red-50 text-red-700 p-3.5 rounded-xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span><?= htmlspecialchars($notifications['error']) ?></span>
            </div>
        <?php endif; ?>
    </div>

        <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6">
        <?= $content ?? '' ?>
    </main>

    <?php if (!empty($user)): ?>
                <div id="liveMessageToast" class="fixed bottom-5 right-5 z-50 hidden max-w-sm bg-white rounded-2xl shadow-lg border border-zinc-200 p-4 transition-all duration-300">
            <div class="flex items-start gap-3">
                <div class="p-2 bg-red-50 text-red-600 rounded-full shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                </div>
                <div class="flex-1">
                    <h4 class="text-sm font-bold text-zinc-900">Nová příchozí zpráva!</h4>
                    <p class="text-xs text-zinc-500 mt-0.5">Právě vám dorazila nová zpráva.</p>
                    <a href="/mailbox" class="inline-block mt-2 text-xs font-semibold text-red-600 hover:text-red-700 hover:underline">
                        Přejít do schránky &rarr;
                    </a>
                </div>
                <button type="button" onclick="document.getElementById('liveMessageToast').classList.add('hidden')" class="text-zinc-400 hover:text-zinc-600 cursor-pointer p-1 rounded-full hover:bg-zinc-100 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <script>
            (function() {
                let previousUnread = <?= intval($unread_messages_count ?? 0) ?>;
                const badge = document.getElementById('navUnreadBadge');
                const toast = document.getElementById('liveMessageToast');

                function pollUnreadMessages() {
                    fetch('/mailbox/unread-count')
                        .then((res) => {
                            if (!res.ok) throw new Error();
                            return res.json();
                        })
                        .then((data) => {
                            const count = parseInt(data.count, 10) || 0;
                            if (badge) {
                                if (count > 0) {
                                    badge.textContent = count;
                                    badge.classList.remove('hidden');
                                } else {
                                    badge.classList.add('hidden');
                                }
                            }
                            if (count > previousUnread) {
                                if (toast) {
                                    toast.classList.remove('hidden');
                                }
                            }
                            previousUnread = count;
                        })
                        .catch(() => {});
                }

                setInterval(pollUnreadMessages, 10000);
            })();
        </script>
    <?php endif; ?>
</body>

</html>
