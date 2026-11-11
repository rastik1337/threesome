<?php

declare(strict_types=1);

namespace App\Services;

use Imagick;
use InvalidArgumentException;
use RuntimeException;

/**
 * Zpracování obrázků a avatarů přes Imagick (JPEG, max 800 px, kvalita 90).
 */
class ImageService
{
    /** @var string[] Povolené grafické formáty pro nahrávání */
    private const ALLOWED_FORMATS = ['JPEG', 'JPG', 'PNG', 'GIF', 'BMP', 'TIFF'];

    /** @var int Cílová šířka normalizovaného obrázku v pixelech */
    private const TARGET_WIDTH = 800;

    /** @var int Kvalita komprese výstupního formátu JPEG v procentech */
    private const JPEG_QUALITY = 90;

    /**
     * Zvaliduje nahraný soubor a převede jej na 800px široký JPEG v kvalitě 90.
     *
     * @param array<string, mixed> $file Prvek z pole $_FILES
     * @param string $subfolder Podadresář pro uložení ('avatars' nebo 'photos')
     * @return string Relativní cesta k uloženému obrázku (např. 'photos/abc123.jpg')
     * @throws InvalidArgumentException Pokud soubor není platný nebo má nepodporovaný formát
     * @throws RuntimeException Pokud se nepodaří vytvořit adresář nebo uložit obrázek
     */
    public static function validateAndConvert(array $file, string $subfolder): string
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Chyba při nahrávání souboru.');
        }
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('Neplatný nahraný soubor.');
        }

        try {
            $image = new Imagick($file['tmp_name']);
        } catch (\Exception $_e) {
            throw new InvalidArgumentException('Nahraný soubor není platný obrázek.');
        }
        $format = strtoupper($image->getImageFormat());
        if (!in_array($format, self::ALLOWED_FORMATS, true)) {
            $image->clear();
            throw new InvalidArgumentException('Nepovolený formát. Podporovány jsou pouze JPEG, PNG, GIF, BMP a TIFF.');
        }
        $image->setIteratorIndex(0);
        $image->scaleImage(self::TARGET_WIDTH, 0);
        $image->stripImage();
        // Konverze formátu na standardní JPEG
        $image->setImageFormat('jpeg');
        // Nastavení kompresní kvality JPEG na 90 %
        $image->setImageCompressionQuality(self::JPEG_QUALITY);

        // Zajištění existence cílového adresáře v public/uploads/ s právy 0775
        $uploadDir = __DIR__ . '/../../public/uploads/' . trim($subfolder, '/');
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            $image->clear();
            throw new RuntimeException('Nepodařilo se vytvořit cílový adresář pro nahrání.');
        }
        $filename = bin2hex(random_bytes(16)) . '.jpg';
        $fullPath = $uploadDir . '/' . $filename;

        // Uložení optimalizovaného souboru na disk
        if (!$image->writeImage($fullPath)) {
            $image->clear();
            throw new RuntimeException('Nepodařilo se uložit zpracovaný obrázek.');
        }

        // Uvolnění paměti alokované knihovnou Imagick
        $image->clear();

        return trim($subfolder, '/') . '/' . $filename;
    }

    /**
     * Bezpečně smaže soubor z adresáře public/uploads s ochranou proti Directory Traversal.
     *
     * @param string $relativePath Relativní cesta k souboru v rámci uploads (např. 'photos/xyz.jpg')
     */
    public static function deleteFile(string $relativePath): void
    {
        $baseDir = realpath(__DIR__ . '/../../public/uploads');
        if ($baseDir === false) {
            return;
        }

        // Kanonizace cesty a kontrola, že mazaný soubor leží uvnitř povoleného kořene uploads
        $fullPath = realpath($baseDir . '/' . $relativePath);
        if ($fullPath !== false && str_starts_with($fullPath, $baseDir) && is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}
