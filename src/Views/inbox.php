<?php

declare(strict_types=1);

/**
 * @@var array{id: int, login: string, role: string}|null $user
 * @var array<int, array<string, mixed>|object>|null $incoming
 * @var array<int, array<string, mixed>|object>|null $outgoing
 * @var array<string, string>|null $notifications
 * @var string|null $csrf_field
 */

$incomingMessages = $incoming ?? [];
$outgoingMessages = $outgoing ?? [];

$decryptText = static function (?string $text): string {
    if ($text === null || $text === '') {
        return '';
    }
    try {
        $decrypted = \App\Core\Encryption::decrypt($text);
        if ($decrypted !== false && $decrypted !== null && $decrypted !== '') {
            return (string) $decrypted;
        }
    } catch (\Throwable) {
        // Fallback to original text if decryption fails or text is plaintext
    }
    return $text;
};

$formatDate = static function (mixed $date): string {
    if ($date instanceof \DateTimeInterface) {
        return $date->format('d. m. Y H:i');
    }
    if (is_string($date) && $date !== '') {
        $timestamp = strtotime($date);
        if ($timestamp !== false) {
            return date('d. m. Y H:i', $timestamp);
        }
        return $date;
    }
    return '-';
};

$normalizeMessage = static function (array|object $item) use ($decryptText, $formatDate): array {
    $isArr = is_array($item);
    $rawSubject = $isArr ? ($item['subject'] ?? null) : ($item->subject ?? null);
    $rawBody = $isArr ? ($item['body'] ?? '') : ($item->body ?? '');
    $isReadRaw = $isArr ? ($item['is_read'] ?? false) : ($item->is_read ?? false);
    $rawCreatedAt = $isArr ? ($item['created_at'] ?? null) : ($item->created_at ?? null);

    return [
        'id' => intval($isArr ? ($item['message_id'] ?? $item['id'] ?? 0) : ($item->message_id ?? $item->id ?? 0)),
        'source_id' => intval($isArr ? ($item['source_id'] ?? 0) : ($item->source_id ?? 0)),
        'target_id' => intval($isArr ? ($item['target_id'] ?? 0) : ($item->target_id ?? 0)),
        'reply_to_id' => !empty($isArr ? ($item['reply_to_id'] ?? null) : ($item->reply_to_id ?? null)) ? intval($isArr ? $item['reply_to_id'] : $item->reply_to_id) : null,
        'source_name' => $isArr ? ($item['source_name'] ?? null) : ($item->source_name ?? null),
        'source_login' => $isArr ? ($item['source_login'] ?? null) : ($item->source_login ?? null),
        'target_name' => $isArr ? ($item['target_name'] ?? null) : ($item->target_name ?? null),
        'target_login' => $isArr ? ($item['target_login'] ?? null) : ($item->target_login ?? null),
        'subject' => $decryptText($rawSubject),
        'body' => $decryptText($rawBody),
        'is_read' => (bool) $isReadRaw,
        'created_at_formatted' => $formatDate($rawCreatedAt),
        'thread' => $isArr ? ($item['thread'] ?? []) : ($item->thread ?? []),
    ];
};

$unreadCount = 0;
$normalizedIncoming = [];
foreach ($incomingMessages as $msg) {
    $norm = $normalizeMessage($msg);
    if (!$norm['is_read']) {
        $unreadCount++;
    }
    $normalizedIncoming[] = $norm;
}

$normalizedOutgoing = [];
foreach ($outgoingMessages as $msg) {
    $normalizedOutgoing[] = $normalizeMessage($msg);
}
?>

<div class="max-w-4xl mx-auto my-3 sm:my-6 space-y-4">

        <div id="unreadBanner" class="flex items-center gap-3 p-3.5 rounded-xl bg-red-50 border border-red-200 text-red-900 shadow-sm transition <?= $unreadCount === 0 ? 'hidden' : '' ?>">
        <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
        </div>
        <div id="unreadBannerText" class="text-xs sm:text-sm font-semibold">
            Máte <span id="unreadCountSpan"><?= $unreadCount ?></span> <span id="unreadWordSpan"><?= $unreadCount === 1 ? 'novou nepřečtenou zprávu' : ($unreadCount < 5 ? 'nové nepřečtené zprávy' : 'nových nepřečtených zpráv') ?></span> v doručené poště.
        </div>
    </div>

        <div class="bg-white rounded-2xl shadow-sm border border-zinc-200 overflow-hidden">

                <div class="p-5 sm:p-6 border-b border-zinc-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 tracking-tight">Poštovní schránka</h1>
                <p class="text-xs text-zinc-500 mt-0.5">Interní komunikační systém pro výměnu zpráv mezi uživateli</p>
            </div>

            <div>
                <a href="/mailbox/compose" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full font-semibold text-xs text-white bg-red-600 hover:bg-red-700 active:bg-red-800 shadow-sm transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Nová zpráva
                </a>
            </div>
        </div>

                <div class="border-b border-zinc-200 bg-zinc-50/70 px-5 sm:px-6 flex gap-4 sm:gap-6">
            <button type="button" id="tabBtnIncoming" class="relative py-3.5 px-1 text-xs font-bold border-b-2 border-red-600 text-red-600 transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                </svg>
                <span>Příchozí</span>
                <span id="tabIncomingCount" class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?= $unreadCount > 0 ? 'bg-red-600 text-white' : 'bg-zinc-200 text-zinc-700' ?>">
                    <?= count($normalizedIncoming) ?><?= $unreadCount > 0 ? " ({$unreadCount} nové)" : "" ?>
                </span>
            </button>

            <button type="button" id="tabBtnOutgoing" class="relative py-3.5 px-1 text-xs font-medium border-b-2 border-transparent text-zinc-500 hover:text-zinc-800 transition flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
                <span>Odeslané</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-zinc-200 text-zinc-700">
                    <?= count($normalizedOutgoing) ?>
                </span>
            </button>
        </div>

                <div class="p-4 sm:p-6">

                        <div id="tabContentIncoming" class="space-y-3">
                <?php if (empty($normalizedIncoming)): ?>
                    <div class="text-center py-12 px-4 rounded-xl border border-dashed border-zinc-200 bg-zinc-50/50">
                        <div class="w-10 h-10 rounded-full bg-zinc-100 text-zinc-400 mx-auto flex items-center justify-center mb-2.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-zinc-800">Žádné příchozí zprávy</h3>
                        <p class="text-xs text-zinc-500 mt-1 max-w-sm mx-auto">Zatím vám nikdo nenapsal. Můžete někoho kontaktovat jako první.</p>
                        <a href="/mailbox/compose" class="inline-flex items-center gap-1 mt-3 text-xs font-semibold text-red-600 hover:text-red-700 hover:underline">
                            Napsat novou zprávu &rarr;
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($normalizedIncoming as $item): ?>
                            <details class="incoming-message-item group bg-white rounded-xl border <?= !$item['is_read'] ? 'border-red-300 ring-1 ring-red-100 bg-red-50/10 is-unread' : 'border-zinc-200 is-read' ?> transition hover:border-zinc-300 overflow-hidden shadow-sm"
                                     data-message-id="<?= htmlspecialchars((string) $item['id']) ?>"
                                     data-is-read="<?= $item['is_read'] ? '1' : '0' ?>">
                                <summary class="p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 cursor-pointer list-none select-none">
                                    <div class="flex items-start sm:items-center gap-3">
                                        <div class="status-dot w-2 h-2 rounded-full shrink-0 mt-1.5 sm:mt-0 <?= !$item['is_read'] ? 'bg-red-600 ring-4 ring-red-100' : 'bg-zinc-300' ?>"></div>
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700">
                                                    Od: <?= htmlspecialchars($item['source_name'] ?? ('@' . ($item['source_login'] ?? 'Uživatel #' . $item['source_id']))) ?>
                                                </span>
                                                <span class="status-badge text-[11px] font-semibold px-2 py-0.5 rounded-full <?= !$item['is_read'] ? 'bg-red-100 text-red-700' : 'bg-zinc-100 text-zinc-600 font-normal' ?>">
                                                    <?= !$item['is_read'] ? 'Nová' : 'Přečteno' ?>
                                                </span>
                                            </div>
                                            <h4 class="subject-heading text-sm <?= !$item['is_read'] ? 'font-bold text-zinc-900' : 'font-semibold text-zinc-700' ?> mt-1 group-hover:text-red-600 transition">
                                                <?= htmlspecialchars($item['subject'] !== '' ? $item['subject'] : 'Bez předmětu') ?>
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2.5 self-end sm:self-auto text-xs text-zinc-400 font-medium">
                                        <time><?= htmlspecialchars($item['created_at_formatted']) ?></time>
                                        <svg class="w-3.5 h-3.5 text-zinc-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </summary>
                                <div class="px-4 pb-4 pt-2 border-t border-zinc-100 bg-zinc-50/50">
                                    <div class="mb-2.5 text-xs text-zinc-500">
                                        Odesílatel: <span class="font-semibold text-zinc-800"><?= htmlspecialchars($item['source_name'] ?? ('@' . ($item['source_login'] ?? 'Uživatel #' . $item['source_id']))) ?></span>
                                        <?php if (!empty($item['source_login'])): ?>
                                            <span class="text-zinc-400">(@<?= htmlspecialchars($item['source_login']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-xs sm:text-sm text-zinc-700 whitespace-pre-line leading-relaxed font-normal bg-white p-3.5 rounded-lg border border-zinc-200/80">
                                        <?= nl2br(htmlspecialchars($item['body'])) ?>
                                    </div>

                                    <?php if (!empty($item['thread']) && count($item['thread']) > 1): ?>
                                        <div class="mt-3.5 pt-3 border-t border-zinc-200/70">
                                            <h5 class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                                </svg>
                                                Historie konverzace (<?= count($item['thread']) ?> zpráv)
                                            </h5>
                                            <div class="space-y-2 border-l-2 border-zinc-200 pl-3 ml-1">
                                                <?php foreach ($item['thread'] as $tMsg): 
                                                    $isCurrent = intval($tMsg['message_id']) === intval($item['id']);
                                                    $tCreated = !empty($tMsg['created_at']) ? (new DateTime($tMsg['created_at']))->format('d. m. Y H:i') : '';
                                                ?>
                                                    <div class="p-2.5 rounded-lg text-xs <?= $isCurrent ? 'bg-red-50/60 border border-red-200 ring-1 ring-red-100' : 'bg-white border border-zinc-200/80' ?>">
                                                        <div class="flex items-center justify-between gap-2 mb-1">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <span class="font-semibold text-zinc-800"><?= htmlspecialchars($tMsg['author_name'] ?? ('@' . ($tMsg['author_login'] ?? ''))) ?></span>
                                                                <?php if (!empty($tMsg['author_login'])): ?>
                                                                    <span class="text-zinc-400">(@<?= htmlspecialchars($tMsg['author_login']) ?>)</span>
                                                                <?php endif; ?>
                                                                <?php if ($isCurrent): ?>
                                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">Tato zpráva</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <time class="text-[11px] text-zinc-400 shrink-0"><?= htmlspecialchars($tCreated) ?></time>
                                                        </div>
                                                        <?php if (!empty($tMsg['subject'])): ?>
                                                            <div class="font-medium text-zinc-700 mb-0.5"><?= htmlspecialchars($tMsg['subject']) ?></div>
                                                        <?php endif; ?>
                                                        <div class="text-zinc-600 whitespace-pre-line leading-relaxed"><?= nl2br(htmlspecialchars($tMsg['body'])) ?></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($item['thread']) && count($item['thread']) > 1): ?>
                                        <div class="mt-3.5 pt-3 border-t border-zinc-200/70">
                                            <h5 class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                                </svg>
                                                Historie konverzace (<?= count($item['thread']) ?> zpráv)
                                            </h5>
                                            <div class="space-y-2 border-l-2 border-zinc-200 pl-3 ml-1">
                                                <?php foreach ($item['thread'] as $tMsg): 
                                                    $isCurrent = intval($tMsg['message_id']) === intval($item['id']);
                                                    $tCreated = !empty($tMsg['created_at']) ? (new DateTime($tMsg['created_at']))->format('d. m. Y H:i') : '';
                                                ?>
                                                    <div class="p-2.5 rounded-lg text-xs <?= $isCurrent ? 'bg-red-50/60 border border-red-200 ring-1 ring-red-100' : 'bg-white border border-zinc-200/80' ?>">
                                                        <div class="flex items-center justify-between gap-2 mb-1">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <span class="font-semibold text-zinc-800"><?= htmlspecialchars($tMsg['author_name'] ?? ('@' . ($tMsg['author_login'] ?? ''))) ?></span>
                                                                <?php if (!empty($tMsg['author_login'])): ?>
                                                                    <span class="text-zinc-400">(@<?= htmlspecialchars($tMsg['author_login']) ?>)</span>
                                                                <?php endif; ?>
                                                                <?php if ($isCurrent): ?>
                                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">Tato zpráva</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <time class="text-[11px] text-zinc-400 shrink-0"><?= htmlspecialchars($tCreated) ?></time>
                                                        </div>
                                                        <?php if (!empty($tMsg['subject'])): ?>
                                                            <div class="font-medium text-zinc-700 mb-0.5"><?= htmlspecialchars($tMsg['subject']) ?></div>
                                                        <?php endif; ?>
                                                        <div class="text-zinc-600 whitespace-pre-line leading-relaxed"><?= nl2br(htmlspecialchars($tMsg['body'])) ?></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mt-3 flex items-center justify-between gap-2 flex-wrap">
                                        <div class="read-action-container">
                                            <?php if (!$item['is_read']): ?>
                                                <form method="POST" action="/mailbox/read" class="mark-read-form inline">
                                                    <?= $csrf_field ?? \App\Core\Csrf::getFormField() ?>
                                                    <input type="hidden" name="message_id" value="<?= htmlspecialchars((string) $item['id']) ?>">
                                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white hover:bg-zinc-50 text-zinc-700 border border-zinc-200 shadow-sm transition cursor-pointer">
                                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        Označit jako přečtené
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 text-xs text-zinc-500 font-medium">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                    Přečteno
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <a href="/mailbox/compose?target_login=<?= urlencode((string) ($item['source_login'] ?? '')) ?>&target_id=<?= urlencode((string) $item['source_id']) ?>&subject=<?= urlencode('Re: ' . $item['subject']) ?>&reply_to_id=<?= urlencode((string) $item['id']) ?>" 
                                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-red-600 hover:bg-red-700 text-white shadow-sm transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                            </svg>
                                            Odpovědět
                                        </a>
                                    </div>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

                        <div id="tabContentOutgoing" class="space-y-3 hidden">
                <?php if (empty($normalizedOutgoing)): ?>
                    <div class="text-center py-12 px-4 rounded-xl border border-dashed border-zinc-200 bg-zinc-50/50">
                        <div class="w-10 h-10 rounded-full bg-zinc-100 text-zinc-400 mx-auto flex items-center justify-center mb-2.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-zinc-800">Žádné odeslané zprávy</h3>
                        <p class="text-xs text-zinc-500 mt-1 max-w-sm mx-auto">Složka odeslaných zpráv je prázdná. Všechny vámi odeslané zprávy se zobrazí zde.</p>
                        <a href="/mailbox/compose" class="inline-flex items-center gap-1 mt-3 text-xs font-semibold text-red-600 hover:text-red-700 hover:underline">
                            Napsat první zprávu &rarr;
                        </a>
                    </div>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($normalizedOutgoing as $item): ?>
                            <details class="group bg-white rounded-xl border border-zinc-200 transition hover:border-zinc-300 overflow-hidden shadow-sm">
                                <summary class="p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 cursor-pointer list-none select-none">
                                    <div class="flex items-start sm:items-center gap-3">
                                        <div class="p-1.5 rounded-full bg-zinc-100 text-zinc-500 shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                            </svg>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-[11px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700">
                                                    Komu: <?= htmlspecialchars($item['target_name'] ?? ('@' . ($item['target_login'] ?? 'Uživatel #' . $item['target_id']))) ?>
                                                </span>
                                                <?php if ($item['is_read']): ?>
                                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                                                        <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        Přečteno příjemcem
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-zinc-500 bg-zinc-100 px-2 py-0.5 rounded-full">
                                                        Doručeno (zatím nepřečteno)
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <h4 class="text-sm font-semibold text-zinc-800 mt-1 group-hover:text-red-600 transition">
                                                <?= htmlspecialchars($item['subject'] !== '' ? $item['subject'] : 'Bez předmětu') ?>
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2.5 self-end sm:self-auto text-xs text-zinc-400 font-medium">
                                        <time><?= htmlspecialchars($item['created_at_formatted']) ?></time>
                                        <svg class="w-3.5 h-3.5 text-zinc-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </summary>
                                <div class="px-4 pb-4 pt-2 border-t border-zinc-100 bg-zinc-50/50">
                                    <div class="mb-2.5 text-xs text-zinc-500">
                                        Příjemce: <span class="font-semibold text-zinc-800"><?= htmlspecialchars($item['target_name'] ?? ('@' . ($item['target_login'] ?? 'Uživatel #' . $item['target_id']))) ?></span>
                                        <?php if (!empty($item['target_login'])): ?>
                                            <span class="text-zinc-400">(@<?= htmlspecialchars($item['target_login']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-xs sm:text-sm text-zinc-700 whitespace-pre-line leading-relaxed font-normal bg-white p-3.5 rounded-lg border border-zinc-200/80">
                                        <?= nl2br(htmlspecialchars($item['body'])) ?>
                                    </div>

                                    <?php if (!empty($item['thread']) && count($item['thread']) > 1): ?>
                                        <div class="mt-3.5 pt-3 border-t border-zinc-200/70">
                                            <h5 class="text-[11px] font-bold text-zinc-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-zinc-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                                                </svg>
                                                Historie konverzace (<?= count($item['thread']) ?> zpráv)
                                            </h5>
                                            <div class="space-y-2 border-l-2 border-zinc-200 pl-3 ml-1">
                                                <?php foreach ($item['thread'] as $tMsg): 
                                                    $isCurrent = intval($tMsg['message_id']) === intval($item['id']);
                                                    $tCreated = !empty($tMsg['created_at']) ? (new DateTime($tMsg['created_at']))->format('d. m. Y H:i') : '';
                                                ?>
                                                    <div class="p-2.5 rounded-lg text-xs <?= $isCurrent ? 'bg-red-50/60 border border-red-200 ring-1 ring-red-100' : 'bg-white border border-zinc-200/80' ?>">
                                                        <div class="flex items-center justify-between gap-2 mb-1">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <span class="font-semibold text-zinc-800"><?= htmlspecialchars($tMsg['author_name'] ?? ('@' . ($tMsg['author_login'] ?? ''))) ?></span>
                                                                <?php if (!empty($tMsg['author_login'])): ?>
                                                                    <span class="text-zinc-400">(@<?= htmlspecialchars($tMsg['author_login']) ?>)</span>
                                                                <?php endif; ?>
                                                                <?php if ($isCurrent): ?>
                                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">Tato zpráva</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <time class="text-[11px] text-zinc-400 shrink-0"><?= htmlspecialchars($tCreated) ?></time>
                                                        </div>
                                                        <?php if (!empty($tMsg['subject'])): ?>
                                                            <div class="font-medium text-zinc-700 mb-0.5"><?= htmlspecialchars($tMsg['subject']) ?></div>
                                                        <?php endif; ?>
                                                        <div class="text-zinc-600 whitespace-pre-line leading-relaxed"><?= nl2br(htmlspecialchars($tMsg['body'])) ?></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>
</div>

<script>
    (function() {
        const btnIncoming = document.getElementById('tabBtnIncoming');
        const btnOutgoing = document.getElementById('tabBtnOutgoing');
        const contentIncoming = document.getElementById('tabContentIncoming');
        const contentOutgoing = document.getElementById('tabContentOutgoing');
        const unreadBanner = document.getElementById('unreadBanner');
        const tabIncomingCount = document.getElementById('tabIncomingCount');
        const totalIncoming = <?= count($normalizedIncoming) ?>;
        let currentUnread = <?= (int) $unreadCount ?>;

        function showIncoming() {
            btnIncoming.classList.add('border-red-600', 'text-red-600', 'font-bold');
            btnIncoming.classList.remove('border-transparent', 'text-zinc-500', 'font-medium');

            btnOutgoing.classList.remove('border-red-600', 'text-red-600', 'font-bold');
            btnOutgoing.classList.add('border-transparent', 'text-zinc-500', 'font-medium');

            contentIncoming.classList.remove('hidden');
            contentOutgoing.classList.add('hidden');
            window.location.hash = 'incoming';
        }

        function showOutgoing() {
            btnOutgoing.classList.add('border-red-600', 'text-red-600', 'font-bold');
            btnOutgoing.classList.remove('border-transparent', 'text-zinc-500', 'font-medium');

            btnIncoming.classList.remove('border-red-600', 'text-red-600', 'font-bold');
            btnIncoming.classList.add('border-transparent', 'text-zinc-500', 'font-medium');

            contentOutgoing.classList.remove('hidden');
            contentIncoming.classList.add('hidden');
            window.location.hash = 'outgoing';
        }

        btnIncoming.addEventListener('click', showIncoming);
        btnOutgoing.addEventListener('click', showOutgoing);

        if (window.location.hash === '#outgoing') {
            showOutgoing();
        }

        function updateUnreadCount() {
            currentUnread = Math.max(0, currentUnread - 1);
            if (currentUnread === 0) {
                if (unreadBanner) {
                    unreadBanner.classList.add('hidden');
                }
                if (tabIncomingCount) {
                    tabIncomingCount.className = 'px-2 py-0.5 rounded-full text-[11px] font-semibold bg-zinc-200 text-zinc-700';
                    tabIncomingCount.textContent = totalIncoming;
                }
            } else {
                const countSpan = document.getElementById('unreadCountSpan');
                const wordSpan = document.getElementById('unreadWordSpan');
                if (countSpan) countSpan.textContent = currentUnread;
                if (wordSpan) {
                    wordSpan.textContent = currentUnread === 1 ? 'novou nepřečtenou zprávu' : (currentUnread < 5 ? 'nové nepřečtené zprávy' : 'nových nepřečtených zpráv');
                }
                if (tabIncomingCount) {
                    tabIncomingCount.className = 'px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-600 text-white';
                    tabIncomingCount.textContent = totalIncoming + ' (' + currentUnread + ' nové)';
                }
            }
        }

        function markItemAsRead(item) {
            if (item.dataset.isRead === '1') return;
            item.dataset.isRead = '1';

            const messageId = item.dataset.messageId;
            item.classList.remove('border-red-300', 'ring-1', 'ring-red-100', 'bg-red-50/10', 'is-unread', 'border-blue-300', 'ring-blue-100', 'bg-blue-50/20');
            item.classList.add('border-zinc-200', 'is-read');

            const dot = item.querySelector('.status-dot');
            if (dot) {
                dot.className = 'status-dot w-2 h-2 rounded-full shrink-0 mt-1.5 sm:mt-0 bg-zinc-300';
            }

            const badge = item.querySelector('.status-badge');
            if (badge) {
                badge.className = 'status-badge text-[11px] font-medium px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600';
                badge.textContent = 'Přečteno';
            }

            const heading = item.querySelector('.subject-heading');
            if (heading) {
                heading.classList.remove('font-bold', 'text-zinc-900');
                heading.classList.add('font-semibold', 'text-zinc-700');
            }

            const actionContainer = item.querySelector('.read-action-container');
            if (actionContainer) {
                actionContainer.innerHTML = '<span class="inline-flex items-center gap-1 text-xs text-zinc-500 font-medium"><svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg> Přečteno</span>';
            }

            updateUnreadCount();

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch('/mailbox/read', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                },
                body: 'message_id=' + encodeURIComponent(messageId) + '&csrf_token=' + encodeURIComponent(csrfToken)
            }).catch(console.error);
        }

        // Auto-mark as read when user expands the message details
        document.querySelectorAll('.incoming-message-item').forEach((item) => {
            item.addEventListener('toggle', () => {
                if (item.open && item.dataset.isRead === '0') {
                    markItemAsRead(item);
                }
            });

            // Handle manual "Označit jako přečtené" button click
            const form = item.querySelector('.mark-read-form');
            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    markItemAsRead(item);
                });
            }
        });
    })();
</script>
