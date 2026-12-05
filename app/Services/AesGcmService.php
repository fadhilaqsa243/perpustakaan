<?php

namespace App\Services;

use RuntimeException;

class AesGcmService
{
    private const CIPHER = 'aes-256-gcm';

    private const NONCE_LEN = 12;

    private const TAG_LEN = 16;

    private string $key;

    public function __construct()
    {
        $hex = (string) config('security.data_encryption_key');

        if (! preg_match('/^[0-9a-f]{64}$/i', $hex)) {
            throw new RuntimeException('DATA_ENCRYPTION_KEY wajib 64 karakter hex (32 byte). Generate: php -r "echo bin2hex(random_bytes(32));"');
        }

        $this->key = hex2bin($hex);
    }

    /**
     * Format simpan: base64(nonce[12] || tag[16] || ciphertext).
     */
    public function encrypt(string $plaintext): string
    {
        $nonce = random_bytes(self::NONCE_LEN);
        $tag = '';

        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $nonce, $tag, '', self::TAG_LEN);

        if ($ciphertext === false) {
            throw new RuntimeException('Enkripsi AES-256-GCM gagal.');
        }

        return base64_encode($nonce.$tag.$ciphertext);
    }

    public function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);

        if ($raw === false || strlen($raw) <= self::NONCE_LEN + self::TAG_LEN) {
            throw new RuntimeException('Ciphertext tidak valid.');
        }

        $nonce = substr($raw, 0, self::NONCE_LEN);
        $tag = substr($raw, self::NONCE_LEN, self::TAG_LEN);
        $ciphertext = substr($raw, self::NONCE_LEN + self::TAG_LEN);

        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $nonce, $tag);

        if ($plaintext === false) {
            throw new RuntimeException('Dekripsi gagal: data dimodifikasi atau kunci salah.');
        }

        return $plaintext;
    }

    /**
     * Dekripsi toleran untuk data legacy (plaintext dari mode vuln).
     */
    public function tryDecrypt(?string $encoded): ?string
    {
        if ($encoded === null || $encoded === '') {
            return null;
        }

        try {
            return $this->decrypt($encoded);
        } catch (RuntimeException) {
            return null;
        }
    }
}
