<?php
/**
 * @@var array<string, mixed> $user Data přihlášeného uživatele ze session
 */

use App\Models\Gender;
use App\Models\Role;
?>
<div class="max-w-2xl mx-auto my-4 sm:my-6 bg-white rounded-2xl shadow-sm border border-zinc-200 overflow-hidden">
    
        <div class="p-6 sm:p-8 pb-6 border-b border-zinc-100">
        <div class="flex flex-col sm:flex-row items-center sm:items-center justify-between gap-5 text-center sm:text-left">
                        <div class="flex flex-col sm:flex-row items-center gap-4">
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-full bg-zinc-100 p-1 border border-zinc-200 overflow-hidden shrink-0 shadow-sm">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="/uploads/<?= htmlspecialchars($user['avatar']) ?>" 
                             alt="Avatar" 
                             class="w-full h-full object-cover rounded-full">
                    <?php else: ?>
                        <div class="w-full h-full bg-red-50 text-red-600 font-bold text-2xl sm:text-3xl flex items-center justify-center rounded-full uppercase">
                            <?= htmlspecialchars(mb_substr($user['login'] ?? 'U', 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 tracking-tight">
                        <?= htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['login'] ?? 'Uživatel')) ?>
                    </h1>
                    <p class="text-xs sm:text-sm text-zinc-500 font-medium">@<?= htmlspecialchars($user['login'] ?? '') ?></p>
                    <div class="mt-2 flex items-center justify-center sm:justify-start gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-zinc-100 text-zinc-700 border border-zinc-200">
                            Role: <?= htmlspecialchars(Role::tryFrom($user['role'] ?? '')?->translate() ?? ($user['role'] ?? 'Uživatel')) ?>
                        </span>
                    </div>
                </div>
            </div>

                        <div class="shrink-0">
                <a href="/profile/edit" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-zinc-700 bg-zinc-100 hover:bg-zinc-200 rounded-full transition">
                    <svg class="w-3.5 h-3.5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                    Upravit profil
                </a>
            </div>
        </div>
    </div>

        <div class="p-6 sm:p-8 space-y-6">
        <div>
            <h2 class="text-xs font-bold text-zinc-400 uppercase tracking-wider mb-3">Informace o profilu</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div class="bg-zinc-50/80 p-3.5 rounded-xl border border-zinc-200/80">
                    <span class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-0.5">Uživatelské jméno</span>
                    <span class="text-sm font-semibold text-zinc-800"><?= htmlspecialchars($user['login'] ?? '-') ?></span>
                </div>

                <div class="bg-zinc-50/80 p-3.5 rounded-xl border border-zinc-200/80">
                    <span class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-0.5">E-mailová adresa</span>
                    <span class="text-sm font-semibold text-zinc-800 break-all"><?= htmlspecialchars($user['email'] ?? '-') ?></span>
                </div>

                <div class="bg-zinc-50/80 p-3.5 rounded-xl border border-zinc-200/80">
                    <span class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-0.5">Jméno a Příjmení</span>
                    <span class="text-sm font-semibold text-zinc-800">
                        <?= htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: '-') ?>
                    </span>
                </div>

                <div class="bg-zinc-50/80 p-3.5 rounded-xl border border-zinc-200/80">
                    <span class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-0.5">Telefonní číslo</span>
                    <span class="text-sm font-semibold text-zinc-800"><?= htmlspecialchars($user['phone'] ?? '-') ?></span>
                </div>

                <div class="bg-zinc-50/80 p-3.5 rounded-xl border border-zinc-200/80">
                    <span class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-0.5">Pohlaví</span>
                    <span class="text-sm font-semibold text-zinc-800">
                        <?= htmlspecialchars(Gender::tryFrom($user['gender'] ?? '')?->translate() ?? ($user['gender'] ?? '-')) ?>
                    </span>
                </div>

                <div class="bg-zinc-50/80 p-3.5 rounded-xl border border-zinc-200/80">
                    <span class="block text-[11px] font-semibold text-zinc-400 uppercase tracking-wider mb-0.5">Typ účtu</span>
                    <span class="text-sm font-semibold text-zinc-800">
                        <?= htmlspecialchars(Role::tryFrom($user['role'] ?? '')?->translate() ?? ($user['role'] ?? 'Uživatel')) ?>
                    </span>
                </div>
            </div>
        </div>

                <div class="pt-4 border-t border-zinc-100 flex flex-col sm:flex-row items-center justify-between gap-3">
            <a href="/" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-semibold text-zinc-600 hover:text-zinc-900 bg-zinc-100 hover:bg-zinc-200 rounded-full transition">
                &larr; Zpět na hlavní stránku
            </a>
            <div class="w-full sm:w-auto flex flex-col sm:flex-row items-center gap-2">
                <a href="/profile/edit" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-full transition shadow-sm">
                    Upravit profil
                </a>
                <form action="/logout" method="POST" class="w-full sm:w-auto inline">
                    <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
                    <button type="submit" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-semibold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 rounded-full transition cursor-pointer">
                        Odhlásit se z účtu
                    </button>
                </form>
            </div>
        </div>

    </div>  
</div>
