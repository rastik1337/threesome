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
                        <label for="photos" class="block text-xs font-bold text-zinc-700 uppercase tracking-wider mb-1.5">Fotografie (jedna či více):</label>
                        <input type="file" id="photos" name="photos[]" multiple accept=".jpg,.jpeg,.png,.gif,.bmp,.tif,.tiff" required 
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
                <?php foreach ($images as $cIndex => $image): ?>
                    <article class="break-inside-avoid bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow duration-200 border border-zinc-200 group mb-4">
                        
                        <?php if (count($image->images) > 1): ?>
                                                        <div class="relative overflow-hidden bg-zinc-100 cursor-pointer card-carousel group/carousel aspect-[3/4]" 
                                 data-card-index="<?= $cIndex ?>" 
                                 onclick="openGalleryModal(<?= $cIndex ?>, getCardActiveSlide(this))">
                                
                                <?php foreach ($image->images as $idx => $subImg): ?>
                                    <img src="/uploads/<?= htmlspecialchars($subImg['file_path']) ?>" 
                                         alt="<?= htmlspecialchars($image->description ?? 'Fotografie') ?>" 
                                         class="carousel-slide w-full h-full object-cover transition-transform duration-200 group-hover:scale-[1.02] <?= $idx === 0 ? 'block' : 'hidden' ?>"
                                         data-slide-index="<?= $idx ?>">
                                <?php endforeach; ?>

                                                                <div class="absolute top-2.5 right-2.5 bg-black/60 backdrop-blur-sm text-white text-[11px] font-semibold px-2 py-0.5 rounded-full flex items-center gap-1 shadow-sm pointer-events-none z-10">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <span><?= count($image->images) ?></span>
                                </div>

                                                                <button type="button" 
                                        onclick="event.stopPropagation(); prevCardSlide(this);" 
                                        class="carousel-prev-btn absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 hover:bg-white text-zinc-800 shadow-md flex items-center justify-center opacity-0 group-hover/carousel:opacity-100 transition-opacity duration-150 cursor-pointer z-10 text-sm font-bold"
                                        title="Předchozí fotografie">
                                    &#10094;
                                </button>
                                <button type="button" 
                                        onclick="event.stopPropagation(); nextCardSlide(this);" 
                                        class="carousel-next-btn absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 hover:bg-white text-zinc-800 shadow-md flex items-center justify-center opacity-0 group-hover/carousel:opacity-100 transition-opacity duration-150 cursor-pointer z-10 text-sm font-bold"
                                        title="Další fotografie">
                                    &#10095;
                                </button>

                                                                <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex items-center gap-1 pointer-events-none z-10">
                                    <?php foreach ($image->images as $idx => $_): ?>
                                        <span class="carousel-dot h-1.5 rounded-full transition-all duration-150 <?= $idx === 0 ? 'bg-white w-3' : 'bg-white/60 w-1.5' ?>"></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                                                        <div class="relative overflow-hidden bg-zinc-100 cursor-pointer" 
                                 onclick="openGalleryModal(<?= $cIndex ?>, 0)">
                                <img src="/uploads/<?= htmlspecialchars($image->file_path) ?>" 
                                     alt="<?= htmlspecialchars($image->description ?? 'Fotografie') ?>" 
                                     class="w-full h-auto object-cover group-hover:scale-[1.02] transition-transform duration-200">
                            </div>
                        <?php endif; ?>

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
                                    <form action="/gallery/delete" method="POST" onsubmit="return confirm('Opravdu chcete smazat tento příspěvek?');">
                                        <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
                                        <input type="hidden" name="image_id" value="<?= $image->image_id ?>">
                                        <?php if ($image->post_id): ?>
                                            <input type="hidden" name="post_id" value="<?= $image->post_id ?>">
                                        <?php endif; ?>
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

<div id="galleryDetailModal" 
     class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6" 
     onclick="closeGalleryModal(event)">
    <div class="relative max-w-4xl w-full bg-white rounded-3xl overflow-hidden shadow-2xl flex flex-col max-h-[92vh]" 
         onclick="event.stopPropagation()">
        
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-zinc-200 bg-white">
            <div class="flex items-center gap-3">
                <div id="modalAuthorAvatar" class="w-8 h-8 rounded-full bg-zinc-100 text-zinc-700 font-bold text-xs flex items-center justify-center uppercase border border-zinc-200">
                    A
                </div>
                <div>
                    <div id="modalAuthorLogin" class="text-sm font-bold text-zinc-900">@autor</div>
                    <div id="modalCreatedAt" class="text-xs text-zinc-400">01.01.2026</div>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span id="modalCounter" class="text-xs font-semibold text-zinc-500 bg-zinc-100 px-2.5 py-1 rounded-full hidden">1 / 1</span>
                <button type="button" 
                        onclick="closeGalleryModal()" 
                        class="w-8 h-8 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-600 flex items-center justify-center transition cursor-pointer text-base font-bold"
                        title="Zavřít okno (Esc)">
                    &times;
                </button>
            </div>
        </div>

                <div class="relative bg-zinc-950 flex-1 flex items-center justify-center min-h-[260px] max-h-[65vh] overflow-hidden">
            <img id="modalImage" src="" alt="Detail fotografie" class="max-h-[65vh] w-auto max-w-full object-contain select-none">
            
                        <button id="modalPrevBtn" type="button" onclick="navigateModal(-1)" 
                    class="absolute left-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/85 text-white flex items-center justify-center shadow-lg transition cursor-pointer text-xl select-none"
                    title="Předchozí fotografie (Šipka vlevo)">
                &#10094;
            </button>
            
                        <button id="modalNextBtn" type="button" onclick="navigateModal(1)" 
                    class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/85 text-white flex items-center justify-center shadow-lg transition cursor-pointer text-xl select-none"
                    title="Další fotografie (Šipka vpravo)">
                &#10095;
            </button>
        </div>

                <div id="modalDescContainer" class="p-4 bg-zinc-50 border-t border-zinc-200">
            <p id="modalDescription" class="text-sm text-zinc-700 whitespace-pre-wrap"></p>
        </div>
    </div>
</div>

<script>
    const galleryItems = <?= json_encode(array_map(function($img) {
        return [
            'id' => $img->post_id ?? $img->image_id,
            'author_login' => $img->author_login ?? 'anonym',
            'created_at' => $img->created_at->format('d.m.Y H:i'),
            'description' => $img->description ?? '',
            'images' => array_map(fn($i) => ['id' => $i['image_id'], 'url' => '/uploads/' . $i['file_path']], $img->images)
        ];
    }, $images ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    function getCardActiveSlide(container) {
        const slides = container.querySelectorAll('.carousel-slide');
        for (let i = 0; i < slides.length; i++) {
            if (!slides[i].classList.contains('hidden')) {
                return i;
            }
        }
        return 0;
    }

    function prevCardSlide(btn) {
        const container = btn.closest('.card-carousel');
        const slides = container.querySelectorAll('.carousel-slide');
        const dots = container.querySelectorAll('.carousel-dot');
        let current = getCardActiveSlide(container);
        slides[current].classList.add('hidden');
        slides[current].classList.remove('block');
        dots[current].className = 'carousel-dot h-1.5 rounded-full transition-all duration-150 bg-white/60 w-1.5';
        
        current = (current - 1 + slides.length) % slides.length;
        
        slides[current].classList.remove('hidden');
        slides[current].classList.add('block');
        dots[current].className = 'carousel-dot h-1.5 rounded-full transition-all duration-150 bg-white w-3';
    }

    function nextCardSlide(btn) {
        const container = btn.closest('.card-carousel');
        const slides = container.querySelectorAll('.carousel-slide');
        const dots = container.querySelectorAll('.carousel-dot');
        let current = getCardActiveSlide(container);
        slides[current].classList.add('hidden');
        slides[current].classList.remove('block');
        dots[current].className = 'carousel-dot h-1.5 rounded-full transition-all duration-150 bg-white/60 w-1.5';
        
        current = (current + 1) % slides.length;
        
        slides[current].classList.remove('hidden');
        slides[current].classList.add('block');
        dots[current].className = 'carousel-dot h-1.5 rounded-full transition-all duration-150 bg-white w-3';
    }

    // Stav a řízení detailního modálního okna
    let currentModalItemIdx = 0;
    let currentModalImgIdx = 0;

    function openGalleryModal(itemIdx, imgIdx = 0) {
        if (!galleryItems[itemIdx]) return;
        currentModalItemIdx = itemIdx;
        currentModalImgIdx = imgIdx;
        updateModalView();
        document.getElementById('galleryDetailModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeGalleryModal(event) {
        if (event && event.target && event.target.id !== 'galleryDetailModal') return;
        document.getElementById('galleryDetailModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    function navigateModal(direction) {
        const item = galleryItems[currentModalItemIdx];
        if (!item) return;
        const nextIdx = currentModalImgIdx + direction;
        if (nextIdx >= 0 && nextIdx < item.images.length) {
            currentModalImgIdx = nextIdx;
            updateModalView();
        }
    }

    function updateModalView() {
        const item = galleryItems[currentModalItemIdx];
        if (!item) return;
        const total = item.images.length;
        const imgData = item.images[currentModalImgIdx];

        document.getElementById('modalImage').src = imgData.url;
        document.getElementById('modalAuthorLogin').textContent = '@' + item.author_login;
        document.getElementById('modalAuthorAvatar').textContent = item.author_login.charAt(0).toUpperCase();
        document.getElementById('modalCreatedAt').textContent = item.created_at;

        const descEl = document.getElementById('modalDescription');
        const descContainer = document.getElementById('modalDescContainer');
        if (item.description && item.description.trim() !== '') {
            descEl.textContent = item.description;
            descContainer.style.display = 'block';
        } else {
            descEl.textContent = '';
            descContainer.style.display = 'none';
        }

        const counterEl = document.getElementById('modalCounter');
        if (total > 1) {
            counterEl.textContent = (currentModalImgIdx + 1) + ' / ' + total;
            counterEl.classList.remove('hidden');
        } else {
            counterEl.classList.add('hidden');
        }

        // Podmíněné zobrazení navigačních šipek:
        // - První fotografie (index 0): levá šipka se nezobrazí (display: none)
        // - Poslední fotografie (index total - 1): pravá šipka se nezobrazí (display: none)
        // - Mezilehlé fotografie: obě šipky se zobrazí (display: flex)
        // - Jediná fotografie (total === 1): žádná šipka se nezobrazí (obě display: none)
        const prevBtn = document.getElementById('modalPrevBtn');
        const nextBtn = document.getElementById('modalNextBtn');

        prevBtn.style.display = currentModalImgIdx > 0 ? 'flex' : 'none';
        nextBtn.style.display = currentModalImgIdx < total - 1 ? 'flex' : 'none';
    }

    // Klávesové ovládání modálního okna
    document.addEventListener('keydown', function(e) {
        const modal = document.getElementById('galleryDetailModal');
        if (modal && !modal.classList.contains('hidden')) {
            if (e.key === 'Escape') {
                closeGalleryModal();
            } else if (e.key === 'ArrowLeft') {
                navigateModal(-1);
            } else if (e.key === 'ArrowRight') {
                navigateModal(1);
            }
        }
    });
</script>
