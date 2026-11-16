<?php
/**
 * @@var array<string, mixed> $user Aktuální údaje uživatele ze session
 * @var array<string, mixed> $old Původní hodnoty formuláře
 * @var string[] $errors Validační chyby
 * @var string|null $csrf_field Skrytý input s CSRF tokenem
 */

use App\Models\Gender;
use App\Models\Role;
?>
<div class="max-w-xl mx-auto bg-white rounded-2xl shadow-lg border border-slate-100 p-6 sm:p-8 my-6">
    <div class="mb-6 border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Úprava profilu</h1>
            <p class="text-sm text-slate-500 mt-1">Zde můžete aktualizovat své osobní údaje a přihlašovací heslo.</p>
        </div>
        <a href="/profile" class="text-sm font-semibold text-blue-600 hover:text-blue-800 transition">
            &larr; Zpět na profil
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200">
            <ul class="text-rose-700 text-sm list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="profileEditForm" method="POST" action="/profile/edit" enctype="multipart/form-data" novalidate class="space-y-5">
        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>

                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200/70 flex flex-wrap items-center justify-between gap-3 text-sm">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Přihlašovací jméno</span>
                <span class="font-bold text-slate-800">@<?= htmlspecialchars($user['login'] ?? ($old['login'] ?? '')) ?></span>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Uživatelská role</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                    <?= htmlspecialchars(Role::tryFrom($user['role'] ?? '')?->translate() ?? ($user['role'] ?? 'Uživatel')) ?>
                </span>
            </div>
        </div>

                <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Profilová fotografie:</label>
            <div class="flex items-center gap-4 mb-3">
                <div class="w-16 h-16 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="/uploads/<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" class="w-full h-full object-cover">
                    <?php else: ?>
                        <span class="text-xl font-bold text-blue-600 uppercase">
                            <?= htmlspecialchars(mb_substr($user['login'] ?? 'U', 0, 1)) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="text-xs text-slate-500">
                    <p class="font-medium text-slate-700">Aktuální profilový obrázek</p>
                    <p>Podporované formáty: JPEG, PNG, GIF, BMP, TIFF (max šířka 800px).</p>
                </div>
            </div>
            <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.gif,.bmp,.tif,.tiff"
                class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer border border-slate-300 rounded-lg p-1.5 bg-slate-50/50">
            <div id="avatarError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="first_name" class="block text-sm font-semibold text-slate-700 mb-1">Jméno:</label>
                <input type="text" id="first_name" name="first_name"
                    value="<?= htmlspecialchars($old['first_name'] ?? ($user['first_name'] ?? '')) ?>"
                    placeholder="Jan" required minlength="2"
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm text-slate-900 transition-colors">
                <div id="firstNameError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>

            <div>
                <label for="last_name" class="block text-sm font-semibold text-slate-700 mb-1">Příjmení:</label>
                <input type="text" id="last_name" name="last_name"
                    value="<?= htmlspecialchars($old['last_name'] ?? ($user['last_name'] ?? '')) ?>"
                    placeholder="Novák" required minlength="2"
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm text-slate-900 transition-colors">
                <div id="lastNameError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">E-mailová adresa:</label>
                <input type="email" id="email" name="email"
                    value="<?= htmlspecialchars($old['email'] ?? ($user['email'] ?? '')) ?>"
                    placeholder="jan.novak@priklad.cz" required
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm text-slate-900 transition-colors">
                <div id="emailError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>

            <div>
                <label for="phone" class="block text-sm font-semibold text-slate-700 mb-1">Telefonní číslo:</label>
                <input type="tel" id="phone" name="phone"
                    value="<?= htmlspecialchars($old['phone'] ?? ($user['phone'] ?? '')) ?>"
                    placeholder="+420 777 546 332" required
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm text-slate-900 transition-colors">
                <div id="phoneError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div>
            <label for="gender" class="block text-sm font-semibold text-slate-700 mb-1">Pohlaví:</label>
            <?php $selectedGender = $old['gender'] ?? ($user['gender'] ?? ''); ?>
            <select id="gender" name="gender" required
                class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm text-slate-900 transition-colors">
                <option value="">-- Vyberte pohlaví --</option>
                <option value="male" <?= $selectedGender === 'male' ? 'selected' : '' ?>>Muž</option>
                <option value="female" <?= $selectedGender === 'female' ? 'selected' : '' ?>>Žena</option>
                <option value="other" <?= $selectedGender === 'other' ? 'selected' : '' ?>>Jiné / Neuvedeno</option>
            </select>
            <div id="genderError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
        </div>

                <div class="pt-4 border-t border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 mb-1">Změna hesla (volitelné)</h3>
            <p class="text-xs text-slate-500 mb-3">Pokud si nepřejete měnit stávající heslo, ponechte obě pole prázdná.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Nové heslo:</label>
                    <input type="password" id="password" name="password" minlength="8"
                        placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm text-slate-900 transition-colors">
                    <div id="passwordError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
                </div>

                <div>
                    <label for="password_confirm" class="block text-sm font-semibold text-slate-700 mb-1">Potvrzení nového hesla:</label>
                    <input type="password" id="password_confirm" name="password_confirm" minlength="8"
                        placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm text-slate-900 transition-colors">
                    <div id="passwordConfirmError" class="text-rose-600 text-xs mt-1 min-h-[1rem]"></div>
                </div>
            </div>
        </div>

                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <a href="/profile" class="w-full sm:w-auto text-center px-4 py-2.5 text-sm font-semibold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                Zrušit
            </a>
            <button type="submit"
                class="w-full sm:w-auto py-2.5 px-6 rounded-lg shadow-md text-sm font-bold text-white bg-blue-600 hover:bg-blue-700 active:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition cursor-pointer">
                Uložit změny
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('profileEditForm');
    if (!form) return;

    const firstNameInput = document.getElementById('first_name');
    const lastNameInput = document.getElementById('last_name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const genderSelect = document.getElementById('gender');
    const passwordInput = document.getElementById('password');
    const passwordConfirmInput = document.getElementById('password_confirm');

    const phoneRegex = /^(\+420|\+421)?\s?([1-9][0-9]{2}\s?[0-9]{3}\s?[0-9]{3})$/;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function setError(input, errorElementId, message) {
        const errorEl = document.getElementById(errorElementId);
        if (errorEl) {
            errorEl.textContent = message;
        }
        if (input) {
            if (message) {
                input.classList.add('border-rose-500', 'focus:ring-rose-500', 'focus:border-rose-500');
            } else {
                input.classList.remove('border-rose-500', 'focus:ring-rose-500', 'focus:border-rose-500');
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

        if (passwordInput.value) {
            if (passwordInput.value.length < 8) {
                setError(passwordInput, 'passwordError', 'Heslo musí mít alespoň 8 znaků.');
                isValid = false;
            } else {
                setError(passwordInput, 'passwordError', '');
            }

            if (passwordConfirmInput && passwordConfirmInput.value !== passwordInput.value) {
                setError(passwordConfirmInput, 'passwordConfirmError', 'Zadaná hesla se neshodují.');
                isValid = false;
            } else if (passwordConfirmInput) {
                setError(passwordConfirmInput, 'passwordConfirmError', '');
            }
        } else {
            setError(passwordInput, 'passwordError', '');
            if (passwordConfirmInput) {
                setError(passwordConfirmInput, 'passwordConfirmError', '');
            }
        }

        if (!isValid) {
            e.preventDefault();
        }
    });
});
</script>
