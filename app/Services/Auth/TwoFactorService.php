<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Auth;

use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Services\AuditService;

final class TwoFactorService
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly AppKeyCipher $cipher,
        private readonly AuditService $audit,
    ) {
    }

    public function enabled(int $userId): bool
    {
        $statement = $this->pdo->prepare('SELECT enabled_at FROM user_totp WHERE user_id = ? LIMIT 1');
        $statement->execute([$userId]);
        $enabledAt = $statement->fetchColumn();
        return is_string($enabledAt) && $enabledAt !== '';
    }

    /** @return array{secret:string,otpauth_uri:string} */
    public function beginSetup(int $userId, string $username): array
    {
        $secret = $this->base32Encode(random_bytes(20));
        return ['secret' => $secret, 'otpauth_uri' => $this->provisioningUri($secret, $username)];
    }

    public function provisioningUri(string $secret, string $username): string
    {
        $issuer = 'Warext';
        $label = rawurlencode($issuer . ':' . $username);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => 30,
        ], '', '&', PHP_QUERY_RFC3986);
        return 'otpauth://totp/' . $label . '?' . $query;
    }

    /** @return list<string> One-time display values; only hashes are persisted. */
    public function enable(int $userId, string $secret, string $code): array
    {
        if (!$this->verifyCode($secret, $code)) {
            throw new \InvalidArgumentException('Doğrulama kodu geçersiz veya süresi dolmuş. Uygulamadaki güncel kodu gir.');
        }
        $encrypted = $this->cipher->encrypt($secret, 'user_totp:' . $userId);
        $codes = [];
        for ($index = 0; $index < 10; $index++) {
            $codes[] = strtoupper(bin2hex(random_bytes(6)));
        }

        $this->pdo->beginTransaction();
        try {
            $save = $this->pdo->prepare(
                'INSERT INTO user_totp (user_id, secret_enc, enabled_at)
                 VALUES (?, ?, UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE secret_enc = VALUES(secret_enc), enabled_at = UTC_TIMESTAMP()'
            );
            $save->execute([$userId, $encrypted]);
            $clear = $this->pdo->prepare('DELETE FROM user_totp_recovery_codes WHERE user_id = ?');
            $clear->execute([$userId]);
            $insert = $this->pdo->prepare('INSERT INTO user_totp_recovery_codes (user_id, code_hash) VALUES (?, ?)');
            foreach ($codes as $recoveryCode) {
                $insert->execute([$userId, hash('sha256', $recoveryCode)]);
            }
            $revokeRemembered = $this->pdo->prepare(
                'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP()
                 WHERE user_id = ? AND revoked_at IS NULL'
            );
            $revokeRemembered->execute([$userId]);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        $this->audit->record($userId, 'auth.totp.enabled', 'user', (string) $userId);
        return $codes;
    }

    public function verifyLoginCode(int $userId, string $code): bool
    {
        $secret = $this->secret($userId);
        if ($secret === null) {
            return false;
        }
        if ($this->verifyCode($secret, $code)) {
            return true;
        }

        $normalized = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', trim($code)) ?? '');
        if (strlen($normalized) !== 12) {
            return false;
        }
        $delete = $this->pdo->prepare('DELETE FROM user_totp_recovery_codes WHERE user_id = ? AND code_hash = ?');
        $delete->execute([$userId, hash('sha256', $normalized)]);
        if ($delete->rowCount() > 0) {
            $this->audit->record($userId, 'auth.totp.recovery_used', 'user', (string) $userId);
            return true;
        }
        return false;
    }

    public function disable(int $userId, string $code): bool
    {
        if (!$this->verifyLoginCode($userId, $code)) {
            return false;
        }
        $deleteCodes = $this->pdo->prepare('DELETE FROM user_totp_recovery_codes WHERE user_id = ?');
        $deleteCodes->execute([$userId]);
        $delete = $this->pdo->prepare('DELETE FROM user_totp WHERE user_id = ?');
        $delete->execute([$userId]);
        $this->audit->record($userId, 'auth.totp.disabled', 'user', (string) $userId);
        return true;
    }

    public function remainingRecoveryCodes(int $userId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM user_totp_recovery_codes WHERE user_id = ?');
        $statement->execute([$userId]);
        return (int) $statement->fetchColumn();
    }

    private function secret(int $userId): ?string
    {
        $statement = $this->pdo->prepare('SELECT secret_enc FROM user_totp WHERE user_id = ? AND enabled_at IS NOT NULL LIMIT 1');
        $statement->execute([$userId]);
        $encrypted = $statement->fetchColumn();
        if (!is_string($encrypted) || $encrypted === '') {
            return null;
        }
        try {
            return $this->cipher->decrypt($encrypted, 'user_totp:' . $userId);
        } catch (\Throwable) {
            return null;
        }
    }

    private function verifyCode(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return false;
        }
        $key = $this->base32Decode($secret);
        if ($key === '') {
            return false;
        }
        $step = intdiv(time(), 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $counter = $step + $offset;
            $binary = pack('N2', 0, $counter);
            $hash = hash_hmac('sha1', $binary, $key, true);
            $position = ord($hash[19]) & 0x0f;
            $number = ((ord($hash[$position]) & 0x7f) << 24)
                | ((ord($hash[$position + 1]) & 0xff) << 16)
                | ((ord($hash[$position + 2]) & 0xff) << 8)
                | (ord($hash[$position + 3]) & 0xff);
            if (hash_equals(str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT), $code)) {
                return true;
            }
        }
        return false;
    }

    private function base32Encode(string $value): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($value) as $character) {
            $bits .= str_pad(decbin(ord($character)), 8, '0', STR_PAD_LEFT);
        }
        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) === 5) {
                $encoded .= $alphabet[bindec($chunk)];
            }
        }
        return $encoded;
    }

    private function base32Decode(string $value): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split(strtoupper(rtrim($value, '='))) as $character) {
            $position = strpos($alphabet, $character);
            if ($position === false) {
                return '';
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $decoded = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $decoded .= chr(bindec($chunk));
            }
        }
        return $decoded;
    }
}
