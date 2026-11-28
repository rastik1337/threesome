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
                            $postId = (int) ($image->post_id ?? $image->image_id);
                            ?>
                            <div class="pt-2 border-t border-zinc-100 flex items-center justify-between">
                                <button type="button" 
                                        onclick="event.stopPropagation(); toggleLike(<?= $postId ?>, this);" 
                                        data-post-id="<?= $postId ?>"
                                        class="like-btn flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition cursor-pointer <?= !empty($image->is_liked) ? 'text-red-600 bg-red-50 hover:bg-red-100 fill-red-600' : 'text-zinc-600 hover:text-red-600 bg-zinc-50 hover:bg-red-50' ?>"
                                        title="<?= !empty($image->is_liked) ? 'Už se mi nelíbí' : 'To se mi líbí' ?>">
                                    <svg class="like-icon w-4 h-4 <?= !empty($image->is_liked) ? 'fill-red-600 stroke-red-600' : 'fill-none stroke-current' ?> transition-transform active:scale-125" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                    <span class="like-count"><?= (int) ($image->likes_count ?? 0) ?></span>
                                </button>

                                <?php if ($isOwner || $isAdmin): ?>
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
                                <?php endif; ?>
                            </div>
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
                <button id="modalLikeBtn" type="button" onclick="toggleModalLike()" 
                        class="flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition cursor-pointer bg-zinc-100 hover:bg-zinc-200 text-zinc-700"
                        title="To se mi líbí">
                    <svg id="modalLikeIcon" class="w-4 h-4 fill-none stroke-current transition-transform active:scale-125" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <span id="modalLikeCount">0</span>
                </button>
                <span id="modalCounter" class="text-xs font-semibold text-zinc-500 bg-zinc-100 px-2.5 py-1 rounded-full hidden">1 / 1</span>
                <button type="button" 
                        onclick="closeGalleryModal()" 
                        class="w-8 h-8 rounded-full bg-zinc-100 hover:bg-zinc-200 text-zinc-600 flex items-center justify-center transition cursor-pointer text-base font-bold"
                        title="Zavřít okno (Esc)">
                    &times;
                </button>
            </div>
        </div>

                <div class="relative bg-zinc-950 flex-1 flex items-center justify-center min-h-[220px] max-h-[50vh] sm:max-h-[55vh] overflow-hidden">
            <img id="modalImage" src="" alt="Detail fotografie" class="max-h-[50vh] sm:max-h-[55vh] w-auto max-w-full object-contain select-none">
            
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

                <div id="modalCommentsSection" class="p-4 sm:p-5 bg-white border-t border-zinc-200 overflow-y-auto max-h-[32vh]">
            <h4 class="text-xs font-bold text-zinc-700 uppercase tracking-wider mb-3 flex items-center justify-between">
                <span class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                    </svg>
                    Komentáře (<span id="modalCommentsCount">0</span>)
                </span>
            </h4>

                        <div id="modalCommentsList" class="space-y-2.5 mb-4">
                            </div>

                        <?php if (!empty($user)): ?>
                <form id="modalCommentForm" onsubmit="submitModalComment(event)" class="mt-3">
                    <input type="hidden" id="modalCommentPostId" name="post_id" value="">
                    <input type="hidden" id="modalCommentImageId" name="image_id" value="">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                    <div class="flex gap-2">
                        <input type="text" 
                               id="modalCommentInput" 
                               name="body" 
                               required 
                               maxlength="5000"
                               placeholder="Napište komentář..." 
                               class="flex-1 px-3.5 py-2 border border-zinc-300 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 transition-colors">
                        <button type="submit" 
                                id="modalCommentSubmitBtn"
                                class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-semibold shadow-sm transition shrink-0 cursor-pointer">
                            Odeslat
                        </button>
                    </div>
                    <div id="modalCommentError" class="text-red-600 text-xs mt-1 hidden"></div>
                </form>
            <?php else: ?>
                <div class="p-2.5 rounded-xl bg-zinc-50 border border-zinc-200 text-xs text-zinc-500 text-center">
                    Pro přidání komentáře se musíte <a href="/login" class="font-semibold text-red-600 hover:underline">přihlásit</a>.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    const galleryItems = <?= json_encode(array_map(function($img) {
        return [
            'id' => $img->post_id ?? $img->image_id,
            'post_id' => $img->post_id ?? $img->image_id,
            'author_login' => $img->author_login ?? 'anonym',
            'created_at' => $img->created_at->format('d.m.Y H:i'),
            'description' => $img->description ?? '',
            'likes_count' => (int) ($img->likes_count ?? 0),
            'is_liked' => !empty($img->is_liked),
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

        const item = galleryItems[itemIdx];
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

        renderModalLikeBtn(item.is_liked, item.likes_count);
        updateModalSlide();
        const postId = item.post_id || item.id;
        const commentPostInput = document.getElementById('modalCommentPostId');
        if (commentPostInput) {
            commentPostInput.value = postId;
        }
        const commentImgInput = document.getElementById('modalCommentImageId');
        if (commentImgInput && item.images[currentModalImgIdx]) {
            commentImgInput.value = item.images[currentModalImgIdx].id;
        }
        loadModalComments(postId);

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
            updateModalSlide(); // Pouze aktualizuje slide - NEZNOVUNAČÍTÁ ani nemaže komentáře!
        }
    }

    function updateModalSlide() {
        const item = galleryItems[currentModalItemIdx];
        if (!item) return;
        const total = item.images.length;
        const imgData = item.images[currentModalImgIdx];

        document.getElementById('modalImage').src = imgData.url;

        const counterEl = document.getElementById('modalCounter');
        if (total > 1) {
            counterEl.textContent = (currentModalImgIdx + 1) + ' / ' + total;
            counterEl.classList.remove('hidden');
        } else {
            counterEl.classList.add('hidden');
        }

        const prevBtn = document.getElementById('modalPrevBtn');
        const nextBtn = document.getElementById('modalNextBtn');

        prevBtn.style.display = currentModalImgIdx > 0 ? 'flex' : 'none';
        nextBtn.style.display = currentModalImgIdx < total - 1 ? 'flex' : 'none';

        const commentImgInput = document.getElementById('modalCommentImageId');
        if (commentImgInput) {
            commentImgInput.value = imgData.id;
        }
    }

    function updateModalView() {
        updateModalSlide();
    }

    // Správa lajků (to se mi líbí) u příspěvků
    function renderModalLikeBtn(isLiked, count) {
        const btn = document.getElementById('modalLikeBtn');
        const icon = document.getElementById('modalLikeIcon');
        const countEl = document.getElementById('modalLikeCount');
        if (!btn || !icon || !countEl) return;

        countEl.textContent = count;
        if (isLiked) {
            btn.className = 'flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition cursor-pointer text-red-600 bg-red-50 hover:bg-red-100 fill-red-600';
            icon.setAttribute('class', 'w-4 h-4 fill-red-600 stroke-red-600 transition-transform active:scale-125');
            btn.title = 'Už se mi nelíbí';
        } else {
            btn.className = 'flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold transition cursor-pointer text-zinc-600 hover:text-red-600 bg-zinc-100 hover:bg-red-50';
            icon.setAttribute('class', 'w-4 h-4 fill-none stroke-current transition-transform active:scale-125');
            btn.title = 'To se mi líbí';
        }
    }

    function updatePostLikeState(postId, isLiked, count) {
        const numericPostId = parseInt(postId, 10);
        // Aktualizace položek v poli galleryItems
        galleryItems.forEach(item => {
            if (parseInt(item.post_id || item.id, 10) === numericPostId) {
                item.is_liked = isLiked;
                item.likes_count = count;
            }
        });

        // Aktualizace tlačítek na kartách feedu
        document.querySelectorAll(`button.like-btn[data-post-id="${numericPostId}"]`).forEach(btn => {
            const countEl = btn.querySelector('.like-count');
            if (countEl) countEl.textContent = count;
            const icon = btn.querySelector('svg');
            if (isLiked) {
                btn.className = 'like-btn flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition cursor-pointer text-red-600 bg-red-50 hover:bg-red-100 fill-red-600';
                if (icon) icon.setAttribute('class', 'like-icon w-4 h-4 fill-red-600 stroke-red-600 transition-transform active:scale-125');
                btn.title = 'Už se mi nelíbí';
            } else {
                btn.className = 'like-btn flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition cursor-pointer text-zinc-600 hover:text-red-600 bg-zinc-50 hover:bg-red-50';
                if (icon) icon.setAttribute('class', 'like-icon w-4 h-4 fill-none stroke-current transition-transform active:scale-125');
                btn.title = 'To se mi líbí';
            }
        });

        // Aktualizace v modálním okně, pokud je otevřené a zobrazuje daný příspěvek
        const currentItem = galleryItems[currentModalItemIdx];
        if (currentItem && parseInt(currentItem.post_id || currentItem.id, 10) === numericPostId) {
            renderModalLikeBtn(isLiked, count);
        }
    }

    async function toggleLike(postId, btnEl) {
        if (!postId) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
            || document.querySelector('input[name="csrf_token"]')?.value 
            || '';

        try {
            const formData = new FormData();
            formData.append('post_id', postId);
            formData.append('csrf_token', csrfToken);

            const resp = await fetch('/gallery/like', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                },
                body: formData
            });

            if (resp.status === 401) {
                window.location.href = '/login';
                return;
            }

            const data = await resp.json();
            if (data.success) {
                updatePostLikeState(postId, data.liked, data.count);
            }
        } catch (e) {
            console.error('Chyba při odesílání lajku:', e);
        }
    }

    function toggleModalLike() {
        const item = galleryItems[currentModalItemIdx];
        if (!item) return;
        const postId = item.post_id || item.id;
        const modalBtn = document.getElementById('modalLikeBtn');
        toggleLike(postId, modalBtn);
    }

    // Načítání a správa komentářů v modálním okně
    let currentLoadingPostId = null;

    async function loadModalComments(postId) {
        currentLoadingPostId = postId;
        const listEl = document.getElementById('modalCommentsList');
        const countEl = document.getElementById('modalCommentsCount');
        const errorEl = document.getElementById('modalCommentError');
        if (errorEl) {
            errorEl.classList.add('hidden');
            errorEl.textContent = '';
        }

        if (!listEl) return;
        listEl.innerHTML = '<div class="text-xs text-zinc-400 py-2">Načítání komentářů...</div>';

        try {
            const resp = await fetch('/gallery/comments?post_id=' + encodeURIComponent(postId), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const data = await resp.json();
            if (currentLoadingPostId !== postId) return;

            if (data.success && Array.isArray(data.comments)) {
                if (countEl) countEl.textContent = data.comments.length;
                if (data.comments.length === 0) {
                    listEl.innerHTML = '<div class="text-xs text-zinc-400 py-2">Zatím žádné komentáře. Buďte první!</div>';
                } else {
                    listEl.innerHTML = '';
                    data.comments.forEach(c => {
                        listEl.appendChild(createCommentElement(c));
                    });
                }
            } else {
                listEl.innerHTML = '<div class="text-xs text-zinc-400 py-2">Nepodařilo se načíst komentáře.</div>';
            }
        } catch (e) {
            if (currentLoadingPostId === postId) {
                listEl.innerHTML = '<div class="text-xs text-zinc-400 py-2">Chyba při načítání komentářů.</div>';
            }
        }
    }

    function createCommentElement(c) {
        const div = document.createElement('div');
        div.className = 'flex items-start gap-2.5 p-2 rounded-xl bg-zinc-50 border border-zinc-100 text-xs';

        const authorName = c.author_name || c.name || ('@' + (c.author_login || c.login || ''));
        const authorLogin = c.author_login || c.login || '';
        const initial = authorLogin ? authorLogin.charAt(0).toUpperCase() : 'U';
        const dateStr = c.created_at_formatted || (c.created_at ? new Date(c.created_at).toLocaleString('cs-CZ') : '');

        let avatarHtml = '';
        if (c.author_avatar || c.avatar_path) {
            const avatarUrl = '/uploads/' + (c.author_avatar || c.avatar_path);
            avatarHtml = `<img src="${escapeHtml(avatarUrl)}" alt="" class="w-6 h-6 rounded-full object-cover shrink-0">`;
        } else {
            avatarHtml = `<div class="w-6 h-6 rounded-full bg-zinc-200 text-zinc-700 font-bold text-[10px] flex items-center justify-center shrink-0 uppercase">${escapeHtml(initial)}</div>`;
        }

        div.innerHTML = `
            ${avatarHtml}
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-1 mb-0.5">
                    <span class="font-bold text-zinc-800 truncate">${escapeHtml(authorName)}</span>
                    <time class="text-[10px] text-zinc-400 shrink-0">${escapeHtml(dateStr)}</time>
                </div>
                <div class="text-zinc-700 whitespace-pre-wrap break-words leading-relaxed">${escapeHtml(c.body)}</div>
            </div>
        `;
        return div;
    }

    function escapeHtml(str) {
        if (!str) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(str).replace(/[&<>"']/g, m => map[m]);
    }

    async function submitModalComment(event) {
        event.preventDefault();
        const form = event.target;
        const input = document.getElementById('modalCommentInput');
        const submitBtn = document.getElementById('modalCommentSubmitBtn');
        const errorEl = document.getElementById('modalCommentError');
        const listEl = document.getElementById('modalCommentsList');
        const countEl = document.getElementById('modalCommentsCount');

        const body = input.value.trim();
        const postId = document.getElementById('modalCommentPostId')?.value 
            || document.getElementById('modalCommentImageId')?.value;
        const csrfToken = form.querySelector('input[name="csrf_token"]')?.value 
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
            || '';

        if (!body || !postId) return;

        if (errorEl) {
            errorEl.classList.add('hidden');
            errorEl.textContent = '';
        }
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');

        try {
            const formData = new FormData();
            formData.append('post_id', postId);
            formData.append('body', body);
            formData.append('csrf_token', csrfToken);

            const resp = await fetch('/gallery/comment', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                },
                body: formData
            });

            const data = await resp.json();

            if (data.success && data.comment) {
                input.value = '';
                // Odstranění zástupného textu, pokud byl seznam prázdný
                if (listEl.children.length === 1 && listEl.children[0].textContent.includes('Zatím žádné komentáře')) {
                    listEl.innerHTML = '';
                }
                listEl.appendChild(createCommentElement(data.comment));
                if (countEl) {
                    const currentCount = parseInt(countEl.textContent, 10) || 0;
                    countEl.textContent = currentCount + 1;
                }
            } else {
                if (errorEl) {
                    errorEl.textContent = data.error || 'Nepodařilo se přidat komentář.';
                    errorEl.classList.remove('hidden');
                }
            }
        } catch (e) {
            if (errorEl) {
                errorEl.textContent = 'Chyba sítě při odesílání komentáře.';
                errorEl.classList.remove('hidden');
            }
        } finally {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        }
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
