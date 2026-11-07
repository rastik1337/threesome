<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Šifrovací algoritmus AES s délkou klíče 256 bitů v režimu CBC (Cipher Block Chaining).
 */
const ALGO = 'aes-256-cbc';

/**
 * Symetrické šifrování AES-256-CBC s náhodným 16bajtovým IV prefixovaným k Base64 výstupu.
 */
class Encryption
{
    /**
     * Zašifruje předaná data symetrickou šifrou AES-256-CBC.
     *
     * Pro každé volání vygeneruje nový náhodný 16bajtový inicializační vektor (IV),
     * provede zašifrování dat, spojí binární IV s šifrovým textem a zakóduje výsledek do Base64.
     *
     * @param mixed $rawData Vstupní data k zašifrování (typicky řetězec)
     * @return string Zašifrovaný text zakódovaný v Base64 s prefixovaným IV
     */
    public static function encrypt(mixed $rawData)
    {
        $encryptionKey = getenv('ENCRYPTION_KEY');
        $ivLength = openssl_cipher_iv_length(ALGO);
        $iv = openssl_random_pseudo_bytes($ivLength);
        $encryptedText = openssl_encrypt((string) $rawData, ALGO, (string) $encryptionKey, 0, $iv);
        return base64_encode($iv . $encryptedText);
    }

    /**
     * Dešifruje Base64 řetězec obsahující prefixovaný IV a šifrový text.
     *
     * Dekóduje data z Base64, oddělí úvodních 16 bajtů jako IV a zbytek dešifruje
     * symetrickým klíčem přes openssl_decrypt().
     *
     * @param string $data Base64 řetězec s prefixovaným IV a šifrovým textem
     * @return string|false Dešifrovaný původní řetězec nebo false při selhání
     */
    public static function decrypt(string $data)
    {
        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            return false;
        }
        $ivLength = openssl_cipher_iv_length(ALGO);
        if (strlen($decoded) < $ivLength) {
            return false;
        }
        $iv = substr($decoded, 0, $ivLength);
        $encryptedText = substr($decoded, $ivLength);
        $encryptionKey = getenv('ENCRYPTION_KEY');
        return openssl_decrypt($encryptedText, ALGO, (string) $encryptionKey, 0, $iv);
    }
}
