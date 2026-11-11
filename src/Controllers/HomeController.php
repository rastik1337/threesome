<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ImageRepo;

/**
 * Výchozí kontroler hlavní stránky aplikace.
 *
 * Zajišťuje načtení feedu fotografií včetně dešifrovaných informací o jejich autorech
 * a vykreslení domovské stránky s mřížkou fotografií.
 */
class HomeController extends Controller
{
    /**
     * Zobrazí hlavní stránku fotogalerie s přehledem všech nahraných fotografií.
     */
    public function index(): void
    {
        $images = ImageRepo::getAllWithAuthor();
        $this->render('home', [
            'title' => 'Galerie',
            'images' => $images,
        ]);
    }
}
