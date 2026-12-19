<?php

declare(strict_types=1);

namespace Lowel\Telepath\Helpers;

use Illuminate\Support\Facades\Crypt;

final class Hasher
{
    public static function shortHash(string $text, int $len = 8): string
    {
        return substr(md5($text), 0, max(0, $len));
    }

    /**
     * Encrypts the given string using the application encrypter (AES + MAC).
     */
    public static function encrypt(string $text): string
    {
        return Crypt::encryptString($text);
    }

    /**
     * Decrypts a value encrypted by {@see self::encrypt()}.
     */
    public static function decrypt(string $text): string
    {
        return Crypt::decryptString($text);
    }
}
