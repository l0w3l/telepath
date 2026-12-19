<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Lowel\Telepath\Helpers\Hasher;

beforeEach(function (): void {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    app()->forgetInstance('encrypter');
    Crypt::clearResolvedInstances();
});

test('hasher encrypts and decrypts strings through the application encrypter', function (): void {
    $encrypted = Hasher::encrypt('secret payload');

    expect($encrypted)->not->toBe('secret payload')
        ->and(Hasher::decrypt($encrypted))->toBe('secret payload');
});

test('hasher rejects tampered encrypted payloads', function (): void {
    $encrypted = Hasher::encrypt('secret payload');

    expect(fn () => Hasher::decrypt($encrypted.'tampered'))->toThrow(DecryptException::class);
});

test('hasher short hash is deterministic and respects length', function (): void {
    expect(Hasher::shortHash('button-class'))->toBe(Hasher::shortHash('button-class'))
        ->and(Hasher::shortHash('button-class', 4))->toHaveLength(4)
        ->and(Hasher::shortHash('button-class'))->toHaveLength(8);
});

test('hasher decrypts legacy base62 values', function (): void {
    expect(Hasher::decrypt('bZPxYHib4W6zMeRdMgs'))->toBe('legacy-payload');
});

test('hasher rejects invalid payloads', function (): void {
    expect(fn () => Hasher::decrypt('not a valid payload!'))->toThrow(DecryptException::class);
});
