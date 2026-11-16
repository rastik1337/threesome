<?php
/**
 * @@var App\Models\User[] $users Seznam všech uživatelů
 */

use App\Models\Role;
use App\Models\Gender;
?>
<div class="max-w-6xl mx-auto my-6 bg-white rounded-2xl shadow-lg border border-slate-100 overflow-hidden">
    <div class="p-6 sm:p-8 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    Administrace
                </span>
                <span class="text-xs text-slate-400 font-medium">RBAC správa</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Správa uživatelů</h1>
            <p class="text-sm text-slate-500 mt-1">Přehled všech registrovaných uživatelů, jejich rolí a oprávnění.</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-sm font-semibold text-slate-600 bg-slate-50 px-3 py-1.5 rounded-lg border border-slate-200">
                Celkem uživatelů: <strong class="text-slate-900"><?= count($users ?? []) ?></strong>
            </span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase tracking-wider font-semibold border-b border-slate-200/80">
                    <th class="py-3.5 px-4 sm:px-6">ID</th>
                    <th class="py-3.5 px-4">Uživatel (Login)</th>
                    <th class="py-3.5 px-4">Jméno a Příjmení</th>
                    <th class="py-3.5 px-4">E-mail</th>
                    <th class="py-3.5 px-4">Telefon</th>
                    <th class="py-3.5 px-4">Pohlaví</th>
                    <th class="py-3.5 px-4">Role</th>
                    <th class="py-3.5 px-4">Registrace</th>
                    <th class="py-3.5 px-4 sm:px-6 text-right">Akce</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="9" class="py-8 text-center text-slate-400">
                            Žádní uživatelé nebyli nalezeni.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-4 px-4 sm:px-6 font-mono text-xs text-slate-400">
                                #<?= htmlspecialchars((string) $u->user_id) ?>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                        <?php if (!empty($u->avatar_path)): ?>
                                            <img src="/uploads/<?= htmlspecialchars($u->avatar_path) ?>" alt="Avatar" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <span class="text-xs font-bold text-blue-600 uppercase">
                                                <?= htmlspecialchars(mb_substr($u->login, 0, 1)) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="font-bold text-slate-900"><?= htmlspecialchars($u->login) ?></span>
                                </div>
                            </td>
                            <td class="py-4 px-4 font-medium text-slate-900">
                                <?= htmlspecialchars(trim($u->first_name . ' ' . $u->last_name) ?: '-') ?>
                            </td>
                            <td class="py-4 px-4 text-slate-600">
                                <?= htmlspecialchars($u->email) ?>
                            </td>
                            <td class="py-4 px-4 text-slate-600">
                                <?= htmlspecialchars($u->phone) ?>
                            </td>
                            <td class="py-4 px-4 text-slate-600">
                                <?= htmlspecialchars($u->gender->translate()) ?>
                            </td>
                            <td class="py-4 px-4">
                                <?php if ($u->role === Role::Admin): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                        Správce
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                        Uživatel
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-4 text-xs text-slate-400">
                                <?= htmlspecialchars($u->created_at->format('d.m.Y H:i')) ?>
                            </td>
                            <td class="py-4 px-4 sm:px-6 text-right">
                                <a href="/admin/users/edit?id=<?= htmlspecialchars((string) $u->user_id) ?>"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg transition">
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
