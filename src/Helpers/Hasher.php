<?php

declare(strict_types=1);

namespace Lowel\Telepath\Helpers;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class Hasher
{
    public const BASE62 = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const ENCRYPTED_PREFIX = 'crypt:';

    public static function shortHash(string $text, int $len = 8): string
    {
        return substr(md5($text), 0, max(0, $len));
    }

    /**
     * Encrypts the given string using the application encrypter (AES + MAC).
     */
    public static function encrypt(string $text): string
    {
        return self::ENCRYPTED_PREFIX.Crypt::encryptString($text);
    }

    /**
     * Decrypts a value encrypted by {@see self::encrypt()} or a legacy base62 value.
     */
    public static function decrypt(string $text): string
    {
        if (str_starts_with($text, self::ENCRYPTED_PREFIX)) {
            return Crypt::decryptString(substr($text, strlen(self::ENCRYPTED_PREFIX)));
        }

        // Backward compatibility with values produced by Hasher::encrypt() before 0.8.
        if (preg_match('/^[0-9a-zA-Z]+$/', $text) !== 1) {
            throw new DecryptException('The payload is invalid.');
        }

        return self::legacyBase62Decode($text);
    }

    private static function legacyBase62Decode(string $encoded): string
    {
        $bytes = [];

        foreach (str_split($encoded) as $char) {
            $digit = strpos(self::BASE62, $char);

            if ($digit === false) {
                throw new DecryptException('The payload is invalid.');
            }

            $carry = $digit;

            for ($i = count($bytes) - 1; $i >= 0; $i--) {
                $value = $bytes[$i] * 62 + $carry;
                $bytes[$i] = $value & 0xFF;
                $carry = $value >> 8;
            }

            while ($carry > 0) {
                array_unshift($bytes, $carry & 0xFF);
                $carry >>= 8;
            }
        }

        while ($bytes !== [] && $bytes[0] === 0) {
            array_shift($bytes);
        }

        return $bytes === [] ? "\0" : pack('C*', ...$bytes);
    }
}
