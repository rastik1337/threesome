<?php
/**
 * @@var array{id: int, login: string, role: string}|null $user Přihlášený uživatel nebo null
 * @var App\Models\Image[] $images Pole všech fotografií s autory
 * @var string|null $csrf_field Skrytý input s CSRF tokenem
 */
?>

<div class="space-y-8">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-zinc-200">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-zinc-900">Fotogalerie</h1>
            <p class="text-sm text-zinc-500 mt-0.5">
                Prohlížejte a sdílejte vizuální nápady a fotografie s komunitou.
            </p>
        </div>

        <?php if ($user !== null): ?>
            <a href="/profile" class="inline-flex items-center gap-1.5 px-4 py-2 bg-zinc-100 hover:bg-zinc-200 text-zinc-800 font-semibold text-sm rounded-full transition shrink-0">
                <span>Můj profil</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        <?php endif; ?>
    </div>

        <?php if ($user !== null): ?>
        <section class="bg-white p-5 sm:p-6 rounded-2xl shadow-sm border border-zinc-200">
            <h2 class="text-base font-bold text-zinc-900 mb-4 flex items-center gap-2">
                <span class="w-6 h-6 rounded-full bg-red-50 text-red-600 flex items-center justify-center text-xs font-bold">+</span>
                Nahrát novou fotografii
            </h2>

            <form action="/gallery/upload" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="photo" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Fotografie:</label>
                        <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.gif,.bmp,.tif,.tiff" required 
                               class="block w-full text-xs text-zinc-500 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 file:text-zinc-800 hover:file:bg-zinc-200 cursor-pointer border border-zinc-200 rounded-xl p-1 bg-zinc-50/50">
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Popisek:</label>
                        <textarea id="description" name="description" rows="2" placeholder="Přidejte krátký popis fotografie..." 
                                  class="w-full px-3 py-2 border border-zinc-200 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 text-sm text-zinc-900 transition-colors"></textarea>
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit" 
                            class="w-full sm:w-auto px-5 py-2 bg-red-600 hover:bg-red-700 text-white font-semibold text-sm rounded-full shadow-sm transition cursor-pointer">
                        Nahrát fotografii
                    </button>
                </div>
            </form>
        </section>
    <?php endif; ?>

        <section>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-zinc-900">Příspěvky</h2>
            <span class="text-xs text-zinc-500 font-medium">Celkem: <?= count($images ?? []) ?></span>
        </div>

        <?php if (empty($images)): ?>
            <div class="text-center py-16 bg-white rounded-2xl border border-dashed border-zinc-300">
                <div class="mx-auto w-12 h-12 text-zinc-400 mb-2 flex items-center justify-center text-3xl">🖼️</div>
                <h3 class="text-sm font-bold text-zinc-700">Zatím nebyly nahrány žádné fotografie</h3>
                <p class="text-xs text-zinc-500 mt-1">Buďte první a přidejte fotografii z formuláře výše.</p>
            </div>
        <?php else: ?>
            <div class="columns-1 sm:columns-2 md:columns-3 lg:columns-4 gap-4 space-y-4">
                <?php foreach ($images as $image): ?>
                    <article class="break-inside-avoid bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow duration-200 border border-zinc-200 group mb-4">
                        
                                                <div class="relative overflow-hidden bg-zinc-100">
                            <img src="/uploads/<?= htmlspecialchars($image->file_path) ?>" 
                                 alt="<?= htmlspecialchars($image->description ?? 'Fotografie') ?>" 
                                 class="w-full h-auto object-cover group-hover:scale-[1.02] transition-transform duration-200">
                        </div>

                                                <div class="p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-6 h-6 rounded-full bg-zinc-100 text-zinc-700 font-bold text-[10px] flex items-center justify-center shrink-0 uppercase border border-zinc-200">
                                        <?= htmlspecialchars(mb_substr($image->author_login ?? 'U', 0, 1)) ?>
                                    </div>
                                    <span class="text-xs font-semibold text-zinc-800 truncate">
                                        @<?= htmlspecialchars($image->author_login ?? 'anonym') ?>
                                    </span>
                                </div>
                                <small class="text-[10px] text-zinc-400 font-medium shrink-0">
                                    <?= $image->created_at->format('d.m.Y H:i') ?>
                                </small>
                            </div>

                            <?php if (!empty($image->description)): ?>
                                <p class="text-xs text-zinc-600 leading-relaxed bg-zinc-50 p-2.5 rounded-xl border border-zinc-100">
                                    <?= htmlspecialchars($image->description) ?>
                                </p>
                            <?php endif; ?>

                                                        <?php 
                            $isOwner = $user !== null && $image->user_id === $user['id'];
                            $isAdmin = $user !== null && ($user['role'] ?? '') === 'admin';
                            if ($isOwner || $isAdmin): 
                            ?>
                                <div class="pt-2 border-t border-zinc-100 flex justify-end">
                                    <form action="/gallery/delete" method="POST" onsubmit="return confirm('Opravdu chcete smazat tuto fotografii?');">
                                        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
                                        <input type="hidden" name="image_id" value="<?= $image->image_id ?>">
                                        <button type="submit" 
                                                class="px-2.5 py-1 text-xs font-medium text-zinc-600 hover:text-red-600 hover:bg-red-50 rounded-full transition cursor-pointer flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-zinc-400 group-hover:text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Smazat
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>
