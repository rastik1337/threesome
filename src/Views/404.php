<?php
/**
 * Šablona chybové stránky 404 (Stránka nenalezena).
 *
 * Zobrazuje se v případě požadavku na neexistující URL trasu.
 */
?>
<div class="min-h-[55vh] flex flex-col items-center justify-center text-center py-12 px-4">
    <div class="w-16 h-16 rounded-full bg-zinc-100 border border-zinc-200 flex items-center justify-center text-zinc-400 mb-4">
        <svg class="w-8 h-8 text-zinc-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
    </div>
    <span class="text-xs font-bold uppercase tracking-wider text-red-600 mb-1.5">Chyba 404</span>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-zinc-900 tracking-tight mb-2">Stránka nenalezena</h1>
    <p class="text-sm text-zinc-500 max-w-sm mb-6 leading-relaxed">
        Hledaná stránka neexistuje, byla přesunuta nebo k ní nemáte dostatečná oprávnění.
    </p>
    <a href="/" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-semibold text-white bg-red-600 hover:bg-red-700 shadow-sm transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        Zpět na hlavní stránku
    </a>
</div>
