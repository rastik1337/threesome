<?php
/**
 * @@var App\Models\User[] $users Seznam všech uživatelů
 */

use App\Models\Role;
use App\Models\Gender;
?>
<div class="max-w-6xl mx-auto my-4 sm:my-6 bg-white rounded-2xl shadow-sm border border-zinc-200 overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-zinc-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-zinc-100 text-zinc-700 border border-zinc-200">
                    Administrace
                </span>
                <span class="text-xs text-zinc-400 font-medium">Správa účtů</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 tracking-tight">Správa uživatelů</h1>
            <p class="text-xs text-zinc-500 mt-0.5">Přehled všech registrovaných uživatelů, jejich rolí a oprávnění.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xs font-semibold text-zinc-600 bg-zinc-50 px-3 py-1 rounded-full border border-zinc-200">
                Celkem uživatelů: <strong class="text-zinc-900"><?= count($users ?? []) ?></strong>
            </span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
                <tr class="bg-zinc-50/80 text-zinc-500 text-[11px] uppercase tracking-wider font-semibold border-b border-zinc-200">
                    <th class="py-3 px-4">ID</th>
                    <th class="py-3 px-4">Uživatel (Login)</th>
                    <th class="py-3 px-4">Jméno a Příjmení</th>
                    <th class="py-3 px-4">E-mail</th>
                    <th class="py-3 px-4">Telefon</th>
                    <th class="py-3 px-4">Pohlaví</th>
                    <th class="py-3 px-4">Role</th>
                    <th class="py-3 px-4">Registrace</th>
                    <th class="py-3 px-4 text-right">Akce</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 text-zinc-700">
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="9" class="py-8 text-center text-zinc-400 text-xs">
                            Žádní uživatelé nebyli nalezeni.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-zinc-50/60 transition-colors">
                            <td class="py-2.5 px-4 font-mono text-xs text-zinc-500 font-medium">
                                #<?= htmlspecialchars((string) $u->user_id) ?>
                            </td>
                            <td class="py-2.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <?php if (!empty($u->avatar_path)): ?>
                                        <div class="w-7 h-7 rounded-full border border-zinc-200 overflow-hidden shrink-0 flex items-center justify-center">
                                            <img src="/uploads/<?= htmlspecialchars($u->avatar_path) ?>" alt="Avatar" class="w-full h-full object-cover">
                                        </div>
                                    <?php else: ?>
                                        <div class="w-7 h-7 rounded-full bg-zinc-800 text-white font-bold text-[10px] uppercase shrink-0 flex items-center justify-center">
                                            <?= htmlspecialchars(mb_substr($u->login, 0, 1)) ?>
                                        </div>
                                    <?php endif; ?>
                                    <span class="font-semibold text-zinc-900 text-xs sm:text-sm">@<?= htmlspecialchars($u->login) ?></span>
                                </div>
                            </td>
                            <td class="py-2.5 px-4 font-medium text-zinc-800 text-xs sm:text-sm">
                                <?= htmlspecialchars(trim($u->first_name . ' ' . $u->last_name) ?: '-') ?>
                            </td>
                            <td class="py-2.5 px-4 text-zinc-600 text-xs">
                                <?= htmlspecialchars($u->email) ?>
                            </td>
                            <td class="py-2.5 px-4 text-zinc-600 text-xs">
                                <?= htmlspecialchars($u->phone) ?>
                            </td>
                            <td class="py-2.5 px-4 text-zinc-600 text-xs">
                                <?= htmlspecialchars($u->gender->translate()) ?>
                            </td>
                            <td class="py-2.5 px-4">
                                <?php if ($u->role === Role::Admin): ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-50 text-red-700 border border-red-200">
                                        Správce
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-zinc-100 text-zinc-700 border border-zinc-200">
                                        Uživatel
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-4 text-xs text-zinc-600 font-medium">
                                <?= htmlspecialchars($u->created_at->format('d.m.Y H:i')) ?>
                            </td>
                            <td class="py-2.5 px-4 text-right">
                                <a href="/admin/users/edit?id=<?= htmlspecialchars((string) $u->user_id) ?>"
                                    class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold text-zinc-700 hover:text-zinc-900 bg-zinc-100 hover:bg-zinc-200 rounded-full transition">
                                    Upravit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
