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
<div class="max-w-xl mx-auto bg-white rounded-2xl shadow-sm border border-zinc-200 p-6 sm:p-8 my-6">
    <div class="mb-6 border-b border-zinc-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Úprava profilu</h1>
            <p class="text-sm text-zinc-500 mt-0.5">Zde můžete aktualizovat své osobní údaje a přihlašovací heslo.</p>
        </div>
        <a href="/profile" class="text-xs font-semibold text-zinc-600 hover:text-zinc-900 transition flex items-center gap-1">
            &larr; Zpět na profil
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200">
            <div class="text-xs font-bold text-red-800 uppercase tracking-wider mb-1">Chyba při ukládání:</div>
            <ul class="text-red-700 text-xs list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="profileEditForm" method="POST" action="/profile/edit" enctype="multipart/form-data" novalidate class="space-y-4">
        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>

                <div class="p-3.5 bg-zinc-50 rounded-xl border border-zinc-200 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div>
                <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider block">Přihlašovací jméno</span>
                <span class="font-semibold text-zinc-800 text-sm">@<?= htmlspecialchars($user['login'] ?? ($old['login'] ?? '')) ?></span>
            </div>
            <div>
                <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider block">Uživatelská role</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-zinc-200 text-zinc-800">
                    <?= htmlspecialchars(Role::tryFrom($user['role'] ?? '')?->translate() ?? ($user['role'] ?? 'Uživatel')) ?>
                </span>
            </div>
        </div>

                <div>
            <label class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Profilová fotografie:</label>
            <div class="flex items-center gap-3.5 mb-2.5">
                <div class="w-14 h-14 rounded-full bg-zinc-100 border border-zinc-200 overflow-hidden shrink-0 flex items-center justify-center">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="/uploads/<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar" class="w-full h-full object-cover">
                    <?php else: ?>
                        <span class="text-lg font-bold text-red-600 uppercase">
                            <?= htmlspecialchars(mb_substr($user['login'] ?? 'U', 0, 1)) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="text-xs text-zinc-500">
                    <p class="font-semibold text-zinc-700">Aktuální profilový obrázek</p>
                    <p class="text-[11px] text-zinc-400">Podporované formáty: JPEG, PNG, GIF, BMP, TIFF (max šířka 800px).</p>
                </div>
            </div>
            <input type="file" id="avatar" name="avatar" accept=".jpg,.jpeg,.png,.gif,.bmp,.tif,.tiff"
                class="block w-full text-xs text-zinc-500 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 file:text-zinc-800 hover:file:bg-zinc-200 cursor-pointer border border-zinc-300 rounded-xl p-1 bg-zinc-50/50">
            <div id="avatarError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="first_name" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Jméno:</label>
                <input type="text" id="first_name" name="first_name"
                    value="<?= htmlspecialchars($old['first_name'] ?? ($user['first_name'] ?? '')) ?>"
                    placeholder="Jan" required minlength="2"
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="firstNameError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>

            <div>
                <label for="last_name" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Příjmení:</label>
                <input type="text" id="last_name" name="last_name"
                    value="<?= htmlspecialchars($old['last_name'] ?? ($user['last_name'] ?? '')) ?>"
                    placeholder="Novák" required minlength="2"
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="lastNameError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="email" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">E-mailová adresa:</label>
                <input type="email" id="email" name="email"
                    value="<?= htmlspecialchars($old['email'] ?? ($user['email'] ?? '')) ?>"
                    placeholder="jan.novak@priklad.cz" required
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="emailError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>

            <div>
                <label for="phone" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Telefonní číslo:</label>
                <input type="tel" id="phone" name="phone"
                    value="<?= htmlspecialchars($old['phone'] ?? ($user['phone'] ?? '')) ?>"
                    placeholder="+420 777 546 332" required
                    class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <div id="phoneError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
            </div>
        </div>

                <div>
            <label for="gender" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Pohlaví:</label>
            <?php $selectedGender = $old['gender'] ?? ($user['gender'] ?? ''); ?>
            <select id="gender" name="gender" required
                class="w-full px-3.5 py-2.5 bg-white border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                <option value="">-- Vyberte pohlaví --</option>
                <option value="male" <?= $selectedGender === 'male' ? 'selected' : '' ?>>Muž</option>
                <option value="female" <?= $selectedGender === 'female' ? 'selected' : '' ?>>Žena</option>
                <option value="other" <?= $selectedGender === 'other' ? 'selected' : '' ?>>Jiné / Neuvedeno</option>
            </select>
            <div id="genderError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
        </div>

                <div class="pt-3 border-t border-zinc-100">
            <h3 class="text-xs font-bold text-zinc-800 uppercase tracking-wider mb-0.5">Změna hesla (volitelné)</h3>
            <p class="text-xs text-zinc-500 mb-3">Pokud si nepřejete měnit stávající heslo, ponechte obě pole prázdná.</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Nové heslo:</label>
                    <input type="password" id="password" name="password" minlength="8"
                        placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                    <div id="passwordError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
                </div>

                <div>
                    <label for="password_confirm" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Potvrzení nového hesla:</label>
                    <input type="password" id="password_confirm" name="password_confirm" minlength="8"
                        placeholder="••••••••"
                        class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
                    <div id="passwordConfirmError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
                </div>
            </div>
        </div>

                <div class="pt-3 border-t border-zinc-100 flex flex-col sm:flex-row items-center justify-between gap-3">
            <a href="/profile" class="w-full sm:w-auto text-center px-4 py-2 text-xs font-semibold text-zinc-600 hover:text-zinc-900 bg-zinc-100 hover:bg-zinc-200 rounded-full transition">
                Zrušit
            </a>
            <button type="submit"
                class="w-full sm:w-auto py-2 px-6 rounded-full shadow-sm text-xs font-semibold text-white bg-red-600 hover:bg-red-700 active:bg-red-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition cursor-pointer">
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
