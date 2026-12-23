<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Auth;

use Warext\MinecraftWeb\Repositories\SettingsRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Services\AuditService;
use Warext\MinecraftWeb\Services\Auth\TwoFactorService;
use Warext\MinecraftWeb\Services\BanService;
use Warext\MinecraftWeb\Services\LoginRateLimiter;
use Warext\MinecraftWeb\Services\Mail\MailSenderInterface;
use Warext\MinecraftWeb\Session\SessionManager;

final class AuthService
{
    public const REMEMBER_COOKIE = 'warext_remember';

    public function __construct(
        private readonly \PDO $pdo,
        private readonly UserRepository $users,
        private readonly SettingsRepository $settings,
        private readonly SessionManager $session,
        private readonly LoginRateLimiter $rateLimiter,
        private readonly BanService $bans,
        private readonly AuditService $audit,
        private readonly MailSenderInterface $mail,
        private readonly string $baseUrl,
        private readonly bool $secureCookies = true,
        private readonly ?TwoFactorService $twoFactor = null,
    ) {
    }

    /**
     * @return array{user_id:int,verification_mail_sent:bool}
     */
    public function register(
        string $username,
        string $email,
        string $password,
        bool $termsAccepted,
        string $ipAddress,
        string $userAgent
    ): array {
        if (!$this->settings->bool(
            'registration',
            'enabled',
            true
        )) {
            throw new AuthException(
                'Kayıt şu anda devre dışı.'
            );
        }

        $username = trim($username);
        $email = mb_strtolower(trim($email));

        if (!preg_match(
            '/^[A-Za-z0-9_]{3,16}$/',
            $username
        )) {
            throw new AuthException(
                'Minecraft kullanıcı adı 3-16 karakter olmalı ve yalnızca harf, rakam veya alt çizgi içermeli.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AuthException(
                'Geçerli bir e-posta adresi gerekli.'
            );
        }

        $this->assertPasswordPolicy($password);

        if (
            $this->settings->bool(
                'registration',
                'terms_required',
                false
            )
            && !$termsAccepted
        ) {
            throw new AuthException(
                'Koşulları kabul etmelisin.'
            );
        }

        if (
            $this->users->findByIdentity($username) !== null
            || $this->users->findByEmail($email) !== null
        ) {
            throw new AuthException(
                'Kullanıcı adı veya e-posta zaten kayıtlı.'
            );
        }

        $verificationMode = $this->settings->get(
            'registration',
            'email_verification',
            'optional'
        ) ?? 'optional';

        if (
            !in_array(
                $verificationMode,
                ['disabled', 'optional', 'required'],
                true
            )
        ) {
            $verificationMode = 'optional';
        }

        $status = $verificationMode === 'required'
            ? 'pending_verification'
            : 'active';

        $this->pdo->beginTransaction();

        try {
            $userId = $this->users->create(
                $username,
                $email,
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                $status,
                $termsAccepted,
                $username
            );

            $this->pdo->commit();
        } catch (\PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if (
                (string) $exception->getCode()
                === '23000'
            ) {
                throw new AuthException(
                    'Kullanıcı adı veya e-posta zaten kayıtlı.'
                );
            }

            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $mailSent = false;

        if ($verificationMode !== 'disabled') {
            $mailSent = $this->sendEmailVerification(
                $userId,
                $email
            );
        }

        $this->audit->record(
            $userId,
            'auth.register',
            'user',
            (string) $userId,
            $ipAddress,
            $userAgent,
            null,
            [
                'verification_mode' => $verificationMode,
                'verification_mail_sent' => $mailSent,
            ]
        );

        return [
            'user_id' => $userId,
            'verification_mail_sent' => $mailSent,
        ];
    }

    /** @return array{user:array<string,mixed>,remember_cookie:?string,requires_two_factor:bool} */
    public function login(
        string $identity,
        string $password,
        bool $remember,
        string $ipAddress,
        string $userAgent
    ): array {
        $identity = trim($identity);

        if (
            $this->rateLimiter->blocked(
                $identity,
                $ipAddress
            )
        ) {
            throw new AuthException(
                'Çok fazla giriş denemesi yapıldı. Daha sonra tekrar dene.'
            );
        }

        $user = $this->users->findByIdentity(
            $identity
        );

        if (
            $user === null
            || !password_verify(
                $password,
                (string) $user['password_hash']
            )
        ) {
            $this->rateLimiter->record(
                $identity,
                $ipAddress,
                false,
                is_array($user)
                    ? (int) $user['id']
                    : null
            );

            throw new AuthException(
                'Kullanıcı adı/e-posta veya parola hatalı.'
            );
        }

        $userId = (int) $user['id'];
        $status = (string) $user['status'];

        if ($status === 'pending_verification') {
            throw new AuthException(
                'Giriş yapmadan önce e-posta doğrulaması gerekli.'
            );
        }

        if ($status !== 'active') {
            throw new AuthException(
                'Bu hesap aktif değil.'
            );
        }

        $ban = $this->bans->activeBan($userId);

        if ($ban !== null) {
            throw new AuthException(
                'Bu hesap şu anda yasaklı.'
            );
        }

        $this->rateLimiter->record(
            $identity,
            $ipAddress,
            true,
            $userId
        );

        if ($this->twoFactor?->enabled($userId) === true) {
            $this->stageTwoFactorLogin($userId, $remember, $ipAddress, $userAgent, 'password');
            return ['user' => $user, 'remember_cookie' => null, 'requires_two_factor' => true];
        }

        $this->session->regenerate();
        $this->session->put(
            'auth_user_id',
            $userId
        );

        $rememberCookie = $remember
            ? $this->issueRememberToken(
                $userId,
                $ipAddress,
                $userAgent
            )
            : null;

        $this->audit->record(
            $userId,
            'auth.login',
            'user',
            (string) $userId,
            $ipAddress,
            $userAgent,
            null,
            ['remember' => $remember]
        );

        return [
            'user' => $user,
            'remember_cookie' => $rememberCookie,
            'requires_two_factor' => false,
        ];
    }

    public function loginLinkedSocialIdentity(
        int $userId,
        string $provider,
        string $ipAddress,
        string $userAgent
    ): bool {
        if ($userId < 1 || !in_array($provider, ['discord', 'google', 'github'], true)) {
            throw new AuthException('Desteklenmeyen giriş sağlayıcısı.');
        }
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new AuthException('Bu sosyal hesap bir Warext hesabına bağlı değil. E-posta ve parola ile giriş yapıp Profil sayfasından hesabını bağla.');
        }

        if ((string) ($user['status'] ?? '') !== 'active') {
            throw new AuthException('Bu Warext hesabı aktif değil. E-posta ve parola ile giriş yap veya destek ekibine ulaş.');
        }
        if ($this->bans->activeBan($userId) !== null) {
            throw new AuthException('Bu hesap şu anda yasaklı.');
        }

        if ($this->twoFactor?->enabled($userId) === true) {
            $this->stageTwoFactorLogin($userId, false, $ipAddress, $userAgent, 'social:' . $provider);
            return true;
        }

        $this->session->regenerate();
        $this->session->put('auth_user_id', $userId);
        $this->audit->record(
            $userId,
            'auth.social_login',
            'user',
            (string) $userId,
            $ipAddress,
            $userAgent,
            null,
            ['provider' => $provider]
        );
        return false;
    }

    public function hasPendingTwoFactorLogin(): bool
    {
        $userId = $this->session->get('pending_2fa_user_id');
        $started = $this->session->get('pending_2fa_started_at');
        return (is_int($userId) || (is_string($userId) && ctype_digit($userId)))
            && (is_int($started) || (is_string($started) && ctype_digit($started)))
            && time() - (int) $started <= 300;
    }

    public function completeTwoFactorLogin(string $code): ?string
    {
        if (!$this->hasPendingTwoFactorLogin()) {
            $this->clearPendingTwoFactorLogin();
            throw new AuthException('İki aşamalı giriş isteğinin süresi doldu. Yeniden giriş yap.');
        }
        $attempts = (int) $this->session->get('pending_2fa_attempts', 0);
        if ($attempts >= 5) {
            $this->clearPendingTwoFactorLogin();
            throw new AuthException('Doğrulama denemesi sınırına ulaşıldı. Yeniden giriş yap.');
        }
        $userId = (int) $this->session->get('pending_2fa_user_id');
        if ($userId < 1 || $this->twoFactor === null || !$this->twoFactor->verifyLoginCode($userId, $code)) {
            $attempts++;
            $this->session->put('pending_2fa_attempts', $attempts);
            if ($attempts >= 5) {
                $this->clearPendingTwoFactorLogin();
                throw new AuthException('Doğrulama denemesi sınırına ulaşıldı. Yeniden giriş yap.');
            }
            throw new AuthException('Doğrulama kodu geçersiz. Tek kullanımlık kurtarma kodunu da girebilirsin.');
        }

        $user = $this->users->findById($userId);
        if ($user === null || (string) ($user['status'] ?? '') !== 'active' || $this->bans->activeBan($userId) !== null) {
            $this->clearPendingTwoFactorLogin();
            throw new AuthException('Bu hesap giriş yapmaya uygun değil.');
        }
        $remember = $this->session->get('pending_2fa_remember') === true;
        $ip = (string) $this->session->get('pending_2fa_ip', '0.0.0.0');
        $agent = (string) $this->session->get('pending_2fa_agent', '');
        $provider = (string) $this->session->get('pending_2fa_provider', 'password');
        $this->clearPendingTwoFactorLogin();
        $this->session->regenerate();
        $this->session->put('auth_user_id', $userId);
        $this->audit->record($userId, 'auth.login.two_factor', 'user', (string) $userId, $ip, $agent, null, ['provider' => $provider, 'remember' => $remember]);
        return $remember ? $this->issueRememberToken($userId, $ip, $agent) : null;
    }

    public function cancelTwoFactorLogin(): void
    {
        $this->clearPendingTwoFactorLogin();
        $this->session->regenerate();
    }

    /** @return array{secret:string,otpauth_uri:string} */
    public function beginTwoFactorSetup(int $userId, string $username): array
    {
        if ($this->twoFactor === null || $this->twoFactor->enabled($userId)) {
            throw new \InvalidArgumentException('İki aşamalı doğrulama başlatılamadı.');
        }
        $setup = $this->twoFactor->beginSetup($userId, $username);
        $this->session->put('pending_totp_user_id', $userId);
        $this->session->put('pending_totp_secret', $setup['secret']);
        $this->session->put('pending_totp_started_at', time());
        return $setup;
    }

    /** @return array{secret:string,otpauth_uri:string} */
    public function twoFactorSetupData(int $userId, string $username): array
    {
        $pendingUser = (int) $this->session->get('pending_totp_user_id', 0);
        $started = (int) $this->session->get('pending_totp_started_at', 0);
        $secret = $this->session->get('pending_totp_secret');
        if ($pendingUser === $userId && $started >= time() - 600 && is_string($secret) && $secret !== '' && $this->twoFactor !== null) {
            return ['secret' => $secret, 'otpauth_uri' => $this->twoFactor->provisioningUri($secret, $username)];
        }
        return $this->beginTwoFactorSetup($userId, $username);
    }

    /** @return list<string> */
    public function confirmTwoFactorSetup(int $userId, string $code): array
    {
        $pendingUser = (int) $this->session->get('pending_totp_user_id', 0);
        $started = (int) $this->session->get('pending_totp_started_at', 0);
        $secret = $this->session->get('pending_totp_secret');
        if ($pendingUser !== $userId || $started < time() - 600 || !is_string($secret) || $secret === '' || $this->twoFactor === null) {
            throw new \InvalidArgumentException('Kurulum oturumu sona erdi. Kurulumu yeniden başlat.');
        }
        $codes = $this->twoFactor->enable($userId, $secret, $code);
        $this->session->forget('pending_totp_user_id');
        $this->session->forget('pending_totp_secret');
        $this->session->forget('pending_totp_started_at');
        return $codes;
    }

    public function disableTwoFactor(int $userId, string $code): bool
    {
        return $this->twoFactor?->disable($userId, $code) ?? false;
    }

    public function twoFactorEnabled(int $userId): bool
    {
        return $this->twoFactor?->enabled($userId) ?? false;
    }

    public function twoFactorRecoveryCodesRemaining(int $userId): int
    {
        return $this->twoFactor?->remainingRecoveryCodes($userId) ?? 0;
    }

    public function logout(
        ?string $rememberCookie,
        ?int $actorUserId = null
    ): string {
        if ($rememberCookie !== null) {
            $selector = $this->selectorFromCookie(
                $rememberCookie
            );

            if ($selector !== null) {
                $statement = $this->pdo->prepare(
                    'UPDATE user_sessions
                     SET revoked_at = UTC_TIMESTAMP()
                     WHERE selector = ?'
                );
                $statement->execute([$selector]);
            }
        }

        $userId = $actorUserId
            ?? $this->currentUserId();

        $this->session->forget('auth_user_id');
        $this->session->regenerate();

        if ($userId !== null) {
            $this->audit->record(
                $userId,
                'auth.logout',
                'user',
                (string) $userId
            );
        }

        return $this->clearRememberCookie();
    }

    /**
     * @return array<string,mixed>|null
     */
    public function currentUser(): ?array
    {
        $userId = $this->currentUserId();

        if ($userId === null) {
            return null;
        }

        $user = $this->users->findById($userId);

        if ($user === null) {
            $this->session->forget(
                'auth_user_id'
            );

            return null;
        }

        return $user;
    }

    /** @return list<array<string,mixed>> */
    public function rememberedSessions(int $userId, ?string $cookieValue): array
    {
        $selector = $cookieValue !== null ? $this->selectorFromCookie($cookieValue) : null;
        $statement = $this->pdo->prepare(
            'SELECT id, selector, ip_address, created_at, last_used_at, expires_at
             FROM user_sessions
             WHERE user_id = ? AND revoked_at IS NULL AND expires_at > UTC_TIMESTAMP()
             ORDER BY COALESCE(last_used_at, created_at) DESC, id DESC'
        );
        $statement->execute([$userId]);
        $sessions = [];
        foreach ($statement->fetchAll() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $row['is_current'] = $selector !== null && hash_equals($selector, (string) $row['selector']);
            unset($row['selector']);
            $sessions[] = $row;
        }

        return $sessions;
    }

    /** Returns whether the revoked remember token belongs to this browser. */
    public function revokeRememberedSession(int $userId, int $sessionId, ?string $cookieValue): bool
    {
        $find = $this->pdo->prepare(
            'SELECT selector FROM user_sessions
             WHERE id = ? AND user_id = ? AND revoked_at IS NULL LIMIT 1'
        );
        $find->execute([$sessionId, $userId]);
        $selector = $find->fetchColumn();
        if (!is_string($selector)) {
            return false;
        }

        $revoke = $this->pdo->prepare(
            'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP()
             WHERE id = ? AND user_id = ? AND revoked_at IS NULL'
        );
        $revoke->execute([$sessionId, $userId]);
        if ($revoke->rowCount() > 0) {
            $this->audit->record($userId, 'auth.remembered_session.revoke', 'user_session', (string) $sessionId);
        }

        $currentSelector = $cookieValue !== null ? $this->selectorFromCookie($cookieValue) : null;
        return $currentSelector !== null && hash_equals($currentSelector, $selector);
    }

    public function revokeAllRememberedSessions(int $userId): int
    {
        $statement = $this->pdo->prepare(
            'UPDATE user_sessions SET revoked_at = UTC_TIMESTAMP()
             WHERE user_id = ? AND revoked_at IS NULL'
        );
        $statement->execute([$userId]);
        $count = $statement->rowCount();
        if ($count > 0) {
            $this->audit->record($userId, 'auth.remembered_sessions.revoke_all', 'user', (string) $userId, null, null, null, ['count' => $count]);
        }

        return $count;
    }

    public function currentUserId(): ?int
    {
        $value = $this->session->get(
            'auth_user_id'
        );

        if (
            !is_int($value)
            && !(
                is_string($value)
                && ctype_digit($value)
            )
        ) {
            return null;
        }

        return (int) $value;
    }

    public function currentUserBanned(): bool
    {
        $userId = $this->currentUserId();

        return $userId !== null
            && $this->bans->activeBan($userId)
                !== null;
    }

    public function resumeRemember(
        ?string $cookieValue,
        string $ipAddress,
        string $userAgent
    ): ?string {
        if (
            $this->currentUserId() !== null
            || $cookieValue === null
        ) {
            return null;
        }

        $parts = explode(
            '.',
            $cookieValue,
            2
        );

        if (count($parts) !== 2) {
            return $this->clearRememberCookie();
        }

        [$selector, $validator] = $parts;

        if (
            !preg_match(
                '/^[a-f0-9]{32}$/',
                $selector
            )
            || $validator === ''
        ) {
            return $this->clearRememberCookie();
        }

        $statement = $this->pdo->prepare(
            'SELECT s.*, u.status
             FROM user_sessions s
             JOIN users u ON u.id = s.user_id
             WHERE s.selector = ?
               AND s.revoked_at IS NULL
               AND s.expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $statement->execute([$selector]);
        $sessionRow = $statement->fetch();

        if (!is_array($sessionRow)) {
            return $this->clearRememberCookie();
        }

        if (
            !hash_equals(
                (string) $sessionRow['token_hash'],
                hash('sha256', $validator)
            )
        ) {
            $this->revokeSelector($selector);

            return $this->clearRememberCookie();
        }

        $userId = (int) $sessionRow['user_id'];

        if (
            (string) $sessionRow['status']
                !== 'active'
            || $this->bans->activeBan($userId)
                !== null
        ) {
            $this->revokeSelector($selector);

            return $this->clearRememberCookie();
        }

        $newValidator = $this->randomToken(32);
        $days = max(
            1,
            $this->settings->int(
                'security',
                'remember_days',
                30
            )
        );
        $expiresAt = gmdate(
            'Y-m-d H:i:s',
            time() + ($days * 86400)
        );

        $update = $this->pdo->prepare(
            'UPDATE user_sessions
             SET token_hash = ?,
                 ip_address = ?,
                 user_agent_hash = ?,
                 last_used_at = UTC_TIMESTAMP(),
                 expires_at = ?
             WHERE id = ?'
        );
        $update->execute([
            hash('sha256', $newValidator),
            $ipAddress,
            hash('sha256', $userAgent),
            $expiresAt,
            (int) $sessionRow['id'],
        ]);

        $this->session->regenerate();
        $this->session->put(
            'auth_user_id',
            $userId
        );

        return $this->rememberCookie(
            $selector . '.' . $newValidator,
            $days
        );
    }

    public function requestPasswordReset(
        string $email
    ): void {
        $user = $this->users->findByEmail(
            $email
        );

        if ($user === null) {
            return;
        }

        $userId = (int) $user['id'];
        $token = $this->randomToken(32);

        $this->pdo->prepare(
            'DELETE FROM password_resets
             WHERE user_id = ? AND used_at IS NULL'
        )->execute([$userId]);

        $statement = $this->pdo->prepare(
            'INSERT INTO password_resets (
                user_id,
                token_hash,
                expires_at
             ) VALUES (?, ?, ?)'
        );
        $statement->execute([
            $userId,
            hash('sha256', $token),
            gmdate(
                'Y-m-d H:i:s',
                time() + 3600
            ),
        ]);

        $link = $this->baseUrl
            . '/password/reset?token='
            . rawurlencode($token);

        $this->mail->send(
            (string) $user['email'],
            'Warext password reset',
            "Open this link within 60 minutes to reset your password:\n\n"
                . $link
        );
    }

    public function isPasswordResetTokenValid(
        string $token
    ): bool {
        $token = trim($token);

        if ($token === '') {
            return false;
        }

        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM password_resets
             WHERE token_hash = ?
               AND used_at IS NULL
               AND expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $statement->execute([
            hash('sha256', $token),
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function resetPassword(
        string $token,
        string $newPassword
    ): void {
        $this->assertPasswordPolicy(
            $newPassword
        );

        $statement = $this->pdo->prepare(
            'SELECT *
             FROM password_resets
             WHERE token_hash = ?
               AND used_at IS NULL
               AND expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $statement->execute([
            hash('sha256', $token),
        ]);
        $row = $statement->fetch();

        if (!is_array($row)) {
            throw new AuthException(
                'Şifre sıfırlama bağlantısı geçersiz veya süresi dolmuş.'
            );
        }

        $userId = (int) $row['user_id'];

        $this->pdo->beginTransaction();

        try {
            $this->users->updatePassword(
                $userId,
                password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                )
            );

            $this->pdo->prepare(
                'UPDATE password_resets
                 SET used_at = UTC_TIMESTAMP()
                 WHERE id = ?'
            )->execute([(int) $row['id']]);

            $this->pdo->prepare(
                'UPDATE user_sessions
                 SET revoked_at = UTC_TIMESTAMP()
                 WHERE user_id = ?
                   AND revoked_at IS NULL'
            )->execute([$userId]);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $this->audit->record(
            $userId,
            'auth.password_reset',
            'user',
            (string) $userId
        );
    }

    public function verifyEmail(string $token): void
    {
        $statement = $this->pdo->prepare(
            'SELECT *
             FROM email_verifications
             WHERE token_hash = ?
               AND used_at IS NULL
               AND expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $statement->execute([
            hash('sha256', $token),
        ]);
        $row = $statement->fetch();

        if (!is_array($row)) {
            throw new AuthException(
                'E-posta doğrulama bağlantısı geçersiz veya süresi dolmuş.'
            );
        }

        $userId = (int) $row['user_id'];

        $this->pdo->beginTransaction();

        try {
            $this->users->markEmailVerified(
                $userId
            );

            $this->pdo->prepare(
                'UPDATE email_verifications
                 SET used_at = UTC_TIMESTAMP()
                 WHERE id = ?'
            )->execute([(int) $row['id']]);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $this->audit->record(
            $userId,
            'auth.email_verified',
            'user',
            (string) $userId
        );
    }

    public function sendEmailVerification(
        int $userId,
        string $email
    ): bool {
        $token = $this->randomToken(32);

        $this->pdo->prepare(
            'DELETE FROM email_verifications
             WHERE user_id = ? AND used_at IS NULL'
        )->execute([$userId]);

        $statement = $this->pdo->prepare(
            'INSERT INTO email_verifications (
                user_id,
                token_hash,
                expires_at
             ) VALUES (?, ?, ?)'
        );
        $statement->execute([
            $userId,
            hash('sha256', $token),
            gmdate(
                'Y-m-d H:i:s',
                time() + 86400
            ),
        ]);

        $link = $this->baseUrl
            . '/email/verify?token='
            . rawurlencode($token);

        return $this->mail->send(
            $email,
            'Verify your Warext email',
            "Open this link within 24 hours to verify your email:\n\n"
                . $link
        );
    }

    public function updateProfile(
        int $userId,
        ?string $displayName,
        ?string $bio,
        ?string $minecraftUsername,
        bool $profilePublic
    ): void {
        $account = $this->users->findById($userId);
        if ($account === null) {
            throw new AuthException('Kullanıcı bulunamadı.');
        }

        $displayName = (string) ($account['username'] ?? '');
        $bio = $bio !== null
            ? trim($bio)
            : null;
        // The account username is the single Minecraft identity used by the site.
        $minecraftUsername = trim((string) ($account['username'] ?? ''));

        if (
            $displayName !== null
            && mb_strlen($displayName) > 80
        ) {
            throw new AuthException(
                'Görünen ad çok uzun.'
            );
        }

        if (
            $bio !== null
            && mb_strlen($bio) > 500
        ) {
            throw new AuthException(
                'Biyografi çok uzun.'
            );
        }

        if (
            $minecraftUsername !== null
            && $minecraftUsername !== ''
            && !preg_match(
                '/^[A-Za-z0-9_]{3,16}$/',
                $minecraftUsername
            )
        ) {
            throw new AuthException(
                'Minecraft kullanıcı adı geçersiz.'
            );
        }

        $this->users->updateProfile(
            $userId,
            $displayName === '' ? null : $displayName,
            $bio === '' ? null : $bio,
            $minecraftUsername === ''
                ? null
                : $minecraftUsername,
            $profilePublic
        );

        $this->audit->record(
            $userId,
            'profile.update',
            'user',
            (string) $userId
        );
    }

    private function issueRememberToken(
        int $userId,
        string $ipAddress,
        string $userAgent
    ): string {
        $selector = bin2hex(
            random_bytes(16)
        );
        $validator = $this->randomToken(32);
        $days = max(
            1,
            $this->settings->int(
                'security',
                'remember_days',
                30
            )
        );

        $statement = $this->pdo->prepare(
            'INSERT INTO user_sessions (
                user_id,
                selector,
                token_hash,
                ip_address,
                user_agent_hash,
                expires_at
             ) VALUES (?, ?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $userId,
            $selector,
            hash('sha256', $validator),
            $ipAddress,
            hash('sha256', $userAgent),
            gmdate(
                'Y-m-d H:i:s',
                time() + ($days * 86400)
            ),
        ]);

        return $this->rememberCookie(
            $selector . '.' . $validator,
            $days
        );
    }

    private function rememberCookie(
        string $value,
        int $days
    ): string {
        $cookie = self::REMEMBER_COOKIE
            . '='
            . rawurlencode($value)
            . '; Path=/; Max-Age='
            . ($days * 86400)
            . '; HttpOnly; SameSite=Lax';

        if ($this->secureCookies) {
            $cookie .= '; Secure';
        }

        return $cookie;
    }

    public function clearRememberCookie(): string
    {
        $cookie = self::REMEMBER_COOKIE
            . '=; Path=/; Max-Age=0; HttpOnly; SameSite=Lax';

        if ($this->secureCookies) {
            $cookie .= '; Secure';
        }

        return $cookie;
    }

    private function selectorFromCookie(
        string $cookieValue
    ): ?string {
        $decoded = rawurldecode($cookieValue);
        $parts = explode('.', $decoded, 2);

        if (
            count($parts) !== 2
            || !preg_match(
                '/^[a-f0-9]{32}$/',
                $parts[0]
            )
        ) {
            return null;
        }

        return $parts[0];
    }

    private function revokeSelector(
        string $selector
    ): void {
        $statement = $this->pdo->prepare(
            'UPDATE user_sessions
             SET revoked_at = UTC_TIMESTAMP()
             WHERE selector = ?'
        );
        $statement->execute([$selector]);
    }

    private function stageTwoFactorLogin(int $userId, bool $remember, string $ipAddress, string $userAgent, string $provider): void
    {
        $this->session->regenerate();
        $this->session->forget('auth_user_id');
        $this->session->put('pending_2fa_user_id', $userId);
        $this->session->put('pending_2fa_started_at', time());
        $this->session->put('pending_2fa_attempts', 0);
        $this->session->put('pending_2fa_remember', $remember);
        $this->session->put('pending_2fa_ip', $ipAddress);
        $this->session->put('pending_2fa_agent', mb_substr($userAgent, 0, 255));
        $this->session->put('pending_2fa_provider', $provider);
    }

    private function clearPendingTwoFactorLogin(): void
    {
        foreach ([
            'pending_2fa_user_id', 'pending_2fa_started_at', 'pending_2fa_attempts',
            'pending_2fa_remember', 'pending_2fa_ip', 'pending_2fa_agent', 'pending_2fa_provider',
        ] as $key) {
            $this->session->forget($key);
        }
    }

    private function randomToken(int $bytes): string
    {
        return rtrim(
            strtr(
                base64_encode(
                    random_bytes($bytes)
                ),
                '+/',
                '-_'
            ),
            '='
        );
    }

    private function assertPasswordPolicy(
        string $password
    ): void {
        if (
            strlen($password) < 12
            || !preg_match('/[A-Za-z]/', $password)
            || !preg_match('/\d/', $password)
        ) {
            throw new AuthException(
                'Parola en az 12 karakter olmalı ve harf ile rakam içermeli.'
            );
        }
    }
}
