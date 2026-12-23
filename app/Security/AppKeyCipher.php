<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Security;

final class AppKeyCipher
{
    private readonly string $key;

    public function __construct(string $appKey)
    {
        if (str_starts_with($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);
            if ($decoded === false) {
                throw new \InvalidArgumentException('APP_KEY is not valid base64.');
            }
            $appKey = $decoded;
        }

        if ($appKey === '') {
            throw new \InvalidArgumentException('APP_KEY is required for credential encryption.');
        }

        $this->key = strlen($appKey) === SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES
            ? $appKey
            : hash('sha256', $appKey, true);
    }

    public function encrypt(string $plaintext, string $context): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ciphertext = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
            $plaintext,
            $context,
            $nonce,
            $this->key
        );

        return 'v1:' . base64_encode($nonce . $ciphertext);
    }

    public function decrypt(string $encoded, string $context): string
    {
        if (!str_starts_with($encoded, 'v1:')) {
            throw new \RuntimeException('Unsupported encrypted value version.');
        }

        $raw = base64_decode(substr($encoded, 3), true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES) {
            throw new \RuntimeException('Encrypted value is malformed.');
        }

        $nonceLength = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        $nonce = substr($raw, 0, $nonceLength);
        $ciphertext = substr($raw, $nonceLength);
        $plaintext = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
            $ciphertext,
            $context,
            $nonce,
            $this->key
        );

        if ($plaintext === false) {
            throw new \RuntimeException('Encrypted value authentication failed.');
        }

        return $plaintext;
    }
}
