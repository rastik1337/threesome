<?php
/**
 * @@var App\Models\User $targetUser Editovaný uživatel
 * @var bool $isSoleAdmin Příznak jediného administrátora v systému
 * @var array $old Původní hodnoty formuláře
 * @var string[] $errors Validační chyby
 * @var string $csrf_field Skrytý input s CSRF tokenem
 */

use App\Models\Role;
use App\Models\Gender;
?>
<div class="max-w-xl mx-auto bg-white rounded-2xl shadow-sm border border-zinc-200 p-6 sm:p-8 my-6">
    <div class="mb-6 border-b border-zinc-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-zinc-100 text-zinc-700 border border-zinc-200">
                    Administrace
                </span>
                <span class="text-xs text-zinc-400 font-medium">Správa rolí a účtů</span>
            </div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Úprava uživatele</h1>
            <p class="text-sm text-zinc-500 mt-0.5">
                Editace profilu a uživatelské role pro účet <strong class="text-zinc-800">@<?= htmlspecialchars($targetUser->login ?? '') ?></strong>.
            </p>
        </div>
        <a href="/admin/users" class="text-xs font-semibold text-zinc-600 hover:text-zinc-900 transition flex items-center gap-1">
            &larr; Zpět na seznam
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200">
            <ul class="text-red-700 text-xs list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($isSoleAdmin)): ?>
        <div class="mb-5 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
            <p class="font-bold flex items-center gap-1.5 mb-1">
                <span>⚠️</span> Upozornění: Jediný administrátor v systému
            </p>
            <p>Tento uživatel je jediným správcem. Nelze mu odebrat roli administrátora, aby nedošlo k uzamčení systému.</p>
        </div>
    <?php endif; ?>

    <form id="adminUserEditForm" method="POST" action="/admin/users/edit" novalidate class="space-y-4">
        <input type="hidden" name="user_id" value="<?= htmlspecialchars((string) ($targetUser->user_id ?? ($old['user_id'] ?? ''))) ?>">
        <input type="hidden" name="id" value="<?= htmlspecialchars((string) ($targetUser->user_id ?? ($old['user_id'] ?? ''))) ?>">
        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>

                <div class="p-3.5 bg-zinc-50 rounded-xl border border-zinc-200 flex items-center justify-between gap-3 text-xs">
            <div>
                <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider block">Přihlašovací jméno (login)</span>
                <span class="font-semibold text-zinc-800 text-sm">@<?= htmlspecialchars($targetUser->login ?? '') ?></span>
            </div>
            <div>
                <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider block">ID uživatele</span>
                <span class="font-mono text-xs text-zinc-600 font-bold">#<?= htmlspecialchars((string) ($targetUser->user_id ?? '')) ?></span>
            </div>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="first_name" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Jméno:</label>
                <input type="text" id="first_name" name="first_name"
                    value="<?= htmlspecialchars($old['first_name'] ?? ($targetUser->first_name ?? '')) ?>"
                    placeholder="Jan" required minlength="2"
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="firstNameError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>

            <div>
                <label for="last_name" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Příjmení:</label>
                <input type="text" id="last_name" name="last_name"
                    value="<?= htmlspecialchars($old['last_name'] ?? ($targetUser->last_name ?? '')) ?>"
                    placeholder="Novák" required minlength="2"
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="lastNameError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="email" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">E-mailová adresa:</label>
                <input type="email" id="email" name="email"
                    value="<?= htmlspecialchars($old['email'] ?? ($targetUser->email ?? '')) ?>"
                    placeholder="jan.novak@priklad.cz" required
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="emailError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>

            <div>
                <label for="phone" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Telefonní číslo:</label>
                <input type="tel" id="phone" name="phone"
                    value="<?= htmlspecialchars($old['phone'] ?? ($targetUser->phone ?? '')) ?>"
                    placeholder="+420 777 546 332" required
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="phoneError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="gender" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Pohlaví:</label>
                <?php $currentGender = $old['gender'] ?? ($targetUser->gender->value ?? ''); ?>
                <select id="gender" name="gender" required
                    class="w-full px-3.5 py-2.5 bg-white border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                    <option value="">-- Vyberte pohlaví --</option>
                    <option value="male" <?= $currentGender === 'male' ? 'selected' : '' ?>>Muž</option>
                    <option value="female" <?= $currentGender === 'female' ? 'selected' : '' ?>>Žena</option>
                    <option value="other" <?= $currentGender === 'other' ? 'selected' : '' ?>>Jiné / Neuvedeno</option>
                </select>
                <div id="genderError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>

            <div>
                <label for="role" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Uživatelská role (RBAC):</label>
                <?php $currentRole = $old['role'] ?? ($targetUser->role->value ?? 'user'); ?>
                <select id="role" name="role" required
                    class="w-full px-3.5 py-2.5 bg-white border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                    <option value="user" <?= $currentRole === 'user' ? 'selected' : '' ?>>Uživatel (běžný účet)</option>
                    <option value="admin" <?= $currentRole === 'admin' ? 'selected' : '' ?>>Správce (administrátor)</option>
                </select>
                <div id="roleError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div class="pt-3 border-t border-zinc-100">
            <h3 class="text-xs font-bold text-zinc-800 uppercase tracking-wider mb-0.5">Nastavit nové heslo (volitelné)</h3>
            <p class="text-xs text-zinc-500 mb-3">Pokud si nepřejete heslo uživateli měnit, ponechte pole prázdné.</p>

            <div>
                <label for="password" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Nové heslo uživatele:</label>
                <input type="password" id="password" name="password" minlength="8"
                    placeholder="Ponechte prázdné pro zachování stávajícího hesla"
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="passwordError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div class="pt-3 border-t border-zinc-100 flex flex-col sm:flex-row items-center justify-between gap-3">
            <a href="/admin/users" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-semibold text-zinc-600 hover:text-zinc-900 bg-zinc-100 hover:bg-zinc-200 rounded-full transition">
                Zrušit
            </a>
            <button type="submit"
                class="w-full sm:w-auto py-2 px-6 rounded-full shadow-sm text-xs font-semibold text-white bg-red-600 hover:bg-red-700 active:bg-red-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition cursor-pointer">
                Uložit uživatele
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('adminUserEditForm');
    if (!form) return;

    const firstNameInput = document.getElementById('first_name');
    const lastNameInput = document.getElementById('last_name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const genderSelect = document.getElementById('gender');
    const roleSelect = document.getElementById('role');
    const passwordInput = document.getElementById('password');

    const phoneRegex = /^(\+420|\+421)?\s?([1-9][0-9]{2}\s?[0-9]{3}\s?[0-9]{3})$/;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function setError(input, errorElementId, message) {
        const errorEl = document.getElementById(errorElementId);
        if (errorEl) {
            errorEl.textContent = message;
        }
        if (input) {
            if (message) {
                input.classList.add('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
            } else {
                input.classList.remove('border-red-500', 'focus:ring-red-500', 'focus:border-red-500');
            }
        }
    }

    form.addEventListener('submit', function (e) {
        let isValid = true;

        if (!firstNameInput.value.trim() || firstNameInput.value.trim().length < 2) {
            setError(firstNameInput, 'firstNameError', 'Vyplňte jméno (minimálně 2 znaky).');
            isValid = false;
        } else {
            setError(firstNameInput, 'firstNameError', '');
        }

        if (!lastNameInput.value.trim() || lastNameInput.value.trim().length < 2) {
            setError(lastNameInput, 'lastNameError', 'Vyplňte příjmení (minimálně 2 znaky).');
            isValid = false;
        } else {
            setError(lastNameInput, 'lastNameError', '');
        }

        if (!emailInput.value.trim() || !emailRegex.test(emailInput.value.trim())) {
            setError(emailInput, 'emailError', 'Zadejte platný formát e-mailové adresy.');
            isValid = false;
        } else {
            setError(emailInput, 'emailError', '');
        }

        if (!phoneInput.value.trim() || !phoneRegex.test(phoneInput.value.trim())) {
            setError(phoneInput, 'phoneError', 'Zadejte platné telefonní číslo v CZ/SK formátu.');
            isValid = false;
        } else {
            setError(phoneInput, 'phoneError', '');
        }

        if (!genderSelect.value) {
            setError(genderSelect, 'genderError', 'Vyberte platné pohlaví.');
            isValid = false;
        } else {
            setError(genderSelect, 'genderError', '');
        }

        if (!roleSelect.value || !['user', 'admin'].includes(roleSelect.value)) {
            setError(roleSelect, 'roleError', 'Vyberte platnou uživatelskou roli.');
            isValid = false;
        } else {
            setError(roleSelect, 'roleError', '');
        }

        if (passwordInput.value && passwordInput.value.length < 8) {
            setError(passwordInput, 'passwordError', 'Heslo musí mít alespoň 8 znaků.');
            isValid = false;
        } else {
            setError(passwordInput, 'passwordError', '');
        }

        if (!isValid) {
            e.preventDefault();
        }
    });
});
</script>
