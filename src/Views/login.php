<?php
/**
 * @@var array<string, string>|null $old Původní hodnoty
 * @var string[]|null $errors Chybová hlášení
 * @var string|null $csrf_field Skrytý input s CSRF tokenem
 */
?>
<div class="max-w-md mx-auto bg-white rounded-2xl shadow-sm border border-zinc-200 p-6 sm:p-8 my-6">
    <div class="mb-6 text-center">
        <div class="inline-flex w-12 h-12 rounded-full bg-red-50 text-red-600 items-center justify-center font-bold text-xl mb-3 border border-red-100">
            P
        </div>
        <h1 class="text-2xl font-bold text-zinc-900 tracking-tight">Vítejte zpět</h1>
        <p class="text-sm text-zinc-500 mt-1">Zadejte své přihlašovací údaje pro vstup do účtu.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200">
            <div class="text-xs font-bold text-red-800 uppercase tracking-wider mb-1">Chyba při přihlášení:</div>
            <ul class="text-red-700 text-xs list-disc list-inside space-y-1">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="loginForm" method="POST" action="/login" novalidate class="space-y-4">
        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
        <div>
            <label for="login" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Uživatelské jméno (login):</label>
            <input type="text" id="login" name="login" value="<?= htmlspecialchars($old['login'] ?? '') ?>"
                placeholder="novakjan77" required
                class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
            <div id="loginError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
        </div>

        <div>
            <label for="password" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1">Heslo:</label>
            <input type="password" id="password" name="password"
                placeholder="••••••••" required
                class="w-full px-3.5 py-2.5 border border-zinc-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors">
            <div id="passwordError" class="text-red-600 text-xs mt-1 min-h-[1rem]"></div>
        </div>

        <div class="pt-2">
            <button type="submit"
                class="w-full flex justify-center py-2.5 px-4 rounded-full shadow-sm text-sm font-semibold text-white bg-red-600 hover:bg-red-700 active:bg-red-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition cursor-pointer">
                Přihlásit se
            </button>
        </div>

        <p class="text-center text-xs text-zinc-500 pt-3 border-t border-zinc-100">
            Nemáte ještě účet? <a href="/register" class="font-semibold text-red-600 hover:text-red-700 hover:underline">Vytvořte ho zde</a>.
        </p>
    </form>
</div>

<script>
    (function() {
        const form = document.getElementById('loginForm');
        const fields = {
            login: {
                input: document.getElementById('login'),
                error: document.getElementById('loginError'),
                validate: (val) => {
                    if (!val.trim()) {
                        return 'Vyplňte přihlašovací jméno.';
                    } else {
                        return '';
                    }
                }
            },
            password: {
                input: document.getElementById('password'),
                error: document.getElementById('passwordError'),
                validate: (val) => {
                    if (!val) {
                        return 'Vyplňte heslo.';
                    } else {
                        return '';
                    }
                }
            }
        };

        Object.keys(fields).forEach((key) => {
            const input = fields[key].input;
            input.addEventListener('blur', () => {
                validateSingle(key);
            });
            input.addEventListener('input', () => {
                validateSingle(key);
            });
        });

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
    })();
</script>
