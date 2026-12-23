<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthException;
use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\DiscordAccountRepository;
use Warext\MinecraftWeb\Repositories\GoogleAccountRepository;
use Warext\MinecraftWeb\Repositories\GithubAccountRepository;
use Warext\MinecraftWeb\Repositories\InventoryRepository;
use Warext\MinecraftWeb\Repositories\OrderRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Integrations\DiscordAccountLinkService;
use Warext\MinecraftWeb\Services\Integrations\SocialLoginService;
use Warext\MinecraftWeb\Services\Integrations\CloudflareTurnstileService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf,
        private readonly ?OrderRepository $orders = null,
        private readonly ?InventoryRepository $inventory = null,
        private readonly ?DiscordAccountLinkService $discordAccounts = null,
        private readonly ?SocialLoginService $socialLogin = null,
        private readonly ?DiscordAccountRepository $discordIdentityAccounts = null,
        private readonly ?GoogleAccountRepository $googleAccounts = null,
        private readonly ?GithubAccountRepository $githubAccounts = null,
        private readonly ?UserRepository $users = null,
        private readonly ?CloudflareTurnstileService $turnstile = null
    ) {
    }

    /** @param array<string,string> $params */
    public function loginForm(
        Request $request,
        array $params = []
    ): Response {
        if ($this->auth->currentUser() !== null) {
            return Response::redirect($this->safeReturnPath((string) $request->query('return_to', '')) ?? '/profile');
        }

        return Response::html(
            $this->views->page(
                'auth.login',
                [
                    'pageTitle' => 'Giriş Yap',
                    'csrf' => $this->csrf->token(),
                    'returnTo' => $this->safeReturnPath((string) $request->query('return_to', '')) ?? '',
                    'error' => null,
                    'socialProviders' => $this->socialLogin?->configuredProviders() ?? [],
                    'socialError' => $this->socialErrorText($request->query('social_error')),
                    'mfaMessage' => (string) $request->query('mfa', '') === 'expired' ? 'Doğrulama oturumunun süresi doldu. Lütfen yeniden giriş yap.' : null,
                    'turnstile' => $this->turnstile?->publicWidgetConfig() ?? [],
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function login(
        Request $request,
        array $params = []
    ): Response {
        try {
            if ($this->turnstile !== null && !$this->turnstile->verify(
                $this->stringBody($request, 'cf-turnstile-response'),
                $request->ip()
            )) {
                throw new AuthException('Cloudflare güvenlik doğrulaması başarısız. Tekrar deneyin.');
            }
            $result = $this->auth->login(
                $this->stringBody($request, 'identity'),
                $this->stringBody($request, 'password'),
                $this->stringBody($request, 'remember') === '1',
                $request->ip(),
                $request->userAgent()
            );

            if ($result['requires_two_factor']) {
                return Response::redirect('/login/tfa');
            }

            $response = Response::redirect($this->safeReturnPath($this->stringBody($request, 'return_to')) ?? '/profile');

            if ($result['remember_cookie'] !== null) {
                $response = $response->withHeader(
                    'Set-Cookie',
                    $result['remember_cookie']
                );
            }

            return $response;
        } catch (AuthException $exception) {
            return Response::html(
                $this->views->page(
                    'auth.login',
                    [
                        'pageTitle' => 'Giriş Yap',
                        'csrf' => $this->csrf->token(),
                        'returnTo' => $this->safeReturnPath($this->stringBody($request, 'return_to')) ?? '',
                        'error' => $exception->getMessage(),
                        'socialProviders' => $this->socialLogin?->configuredProviders() ?? [],
                        'socialError' => null,
                        'turnstile' => $this->turnstile?->publicWidgetConfig() ?? [],
                    ]
                ),
                422
            );
        }
    }

    /** @param array<string,string> $params */
    public function twoFactorLoginForm(Request $request, array $params = []): Response
    {
        if ($this->auth->currentUser() !== null) {
            return Response::redirect('/profile');
        }
        if (!$this->auth->hasPendingTwoFactorLogin()) {
            return Response::redirect('/login');
        }
        return Response::html($this->views->page('auth.tfa-login', [
            'pageTitle' => 'İki Aşamalı Doğrulama',
            'csrf' => $this->csrf->token(),
            'error' => null,
        ]));
    }

    /** @param array<string,string> $params */
    public function verifyTwoFactorLogin(Request $request, array $params = []): Response
    {
        try {
            $rememberCookie = $this->auth->completeTwoFactorLogin($this->stringBody($request, 'code'));
            $response = Response::redirect('/profile');
            return $rememberCookie !== null ? $response->withHeader('Set-Cookie', $rememberCookie) : $response;
        } catch (AuthException $exception) {
            if (!$this->auth->hasPendingTwoFactorLogin()) {
                return Response::redirect('/login?mfa=expired');
            }
            return Response::html($this->views->page('auth.tfa-login', [
                'pageTitle' => 'İki Aşamalı Doğrulama',
                'csrf' => $this->csrf->token(),
                'error' => $exception->getMessage(),
            ]), 422);
        }
    }

    /** @param array<string,string> $params */
    public function cancelTwoFactorLogin(Request $request, array $params = []): Response
    {
        $this->auth->cancelTwoFactorLogin();
        return Response::redirect('/login');
    }

    /** @param array<string,string> $params */
    public function twoFactorSettings(Request $request, array $params = []): Response
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return Response::redirect('/login');
        }
        $enabled = $this->auth->twoFactorEnabled((int) $user['id']);
        $setup = !$enabled ? $this->auth->twoFactorSetupData((int) $user['id'], (string) $user['username']) : null;
        return Response::html($this->views->page('auth.tfa', [
            'pageTitle' => 'İki Aşamalı Doğrulama',
            'csrf' => $this->csrf->token(),
            'twoFactorEnabled' => $enabled,
            'twoFactorSetup' => $setup,
            'recoveryCodesRemaining' => $this->auth->twoFactorRecoveryCodesRemaining((int) $user['id']),
            'message' => (string) $request->query('mfa', '') === 'disabled' ? 'İki aşamalı doğrulama kapatıldı.' : null,
            'error' => null,
        ]));
    }

    /** @param array<string,string> $params */
    public function enableTwoFactor(Request $request, array $params = []): Response
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return Response::redirect('/login');
        }
        try {
            $codes = $this->auth->confirmTwoFactorSetup((int) $user['id'], $this->stringBody($request, 'code'));
            return Response::html($this->views->page('auth.tfa-recovery', [
                'pageTitle' => 'Kurtarma Kodların',
                'csrf' => $this->csrf->token(),
                'recoveryCodes' => $codes,
            ]))->withHeader('Set-Cookie', $this->auth->clearRememberCookie());
        } catch (\InvalidArgumentException $exception) {
            return Response::html($this->views->page('auth.tfa', [
                'pageTitle' => 'İki Aşamalı Doğrulama',
                'csrf' => $this->csrf->token(),
                'twoFactorEnabled' => false,
                'twoFactorSetup' => $this->auth->twoFactorSetupData((int) $user['id'], (string) $user['username']),
                'recoveryCodesRemaining' => 0,
                'message' => null,
                'error' => $exception->getMessage(),
            ]), 422);
        }
    }

    /** @param array<string,string> $params */
    public function disableTwoFactor(Request $request, array $params = []): Response
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            return Response::redirect('/login');
        }
        if (!$this->auth->disableTwoFactor((int) $user['id'], $this->stringBody($request, 'code'))) {
            return Response::html($this->views->page('auth.tfa', [
                'pageTitle' => 'İki Aşamalı Doğrulama',
                'csrf' => $this->csrf->token(),
                'twoFactorEnabled' => true,
                'twoFactorSetup' => null,
                'recoveryCodesRemaining' => $this->auth->twoFactorRecoveryCodesRemaining((int) $user['id']),
                'message' => null,
                'error' => 'Doğrulama veya kurtarma kodu geçersiz.',
            ]), 422);
        }
        return Response::redirect('/profile/tfa?mfa=disabled');
    }

    /** @param array<string,string> $params */
    public function registerForm(
        Request $request,
        array $params = []
    ): Response {
        if ($this->auth->currentUser() !== null) {
            return Response::redirect('/profile');
        }

        return Response::html(
            $this->views->page(
                'auth.register',
                [
                    'pageTitle' => 'Hesap Oluştur',
                    'csrf' => $this->csrf->token(),
                    'error' => null,
                    'message' => null,
                    'turnstile' => $this->turnstile?->publicWidgetConfig() ?? [],
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function register(
        Request $request,
        array $params = []
    ): Response {
        try {
            if ($this->turnstile !== null && !$this->turnstile->verify(
                $this->stringBody($request, 'cf-turnstile-response'),
                $request->ip()
            )) {
                throw new AuthException('Cloudflare güvenlik doğrulaması başarısız. Tekrar deneyin.');
            }
            $result = $this->auth->register(
                $this->stringBody($request, 'username'),
                $this->stringBody($request, 'email'),
                $this->stringBody($request, 'password'),
                $this->stringBody($request, 'terms') === '1',
                $request->ip(),
                $request->userAgent()
            );

            $message = $result['verification_mail_sent']
                ? 'Hesabın oluşturuldu. Doğrulama e-postası gönderildi.'
                : 'Hesabın oluşturuldu. Artık giriş yapabilirsin.';

            return Response::html(
                $this->views->page(
                    'auth.register',
                    [
                        'pageTitle' => 'Hesap Oluştur',
                        'csrf' => $this->csrf->token(),
                        'error' => null,
                        'message' => $message,
                        'turnstile' => $this->turnstile?->publicWidgetConfig() ?? [],
                    ]
                ),
                201
            );
        } catch (AuthException $exception) {
            return Response::html(
                $this->views->page(
                    'auth.register',
                    [
                        'pageTitle' => 'Hesap Oluştur',
                        'csrf' => $this->csrf->token(),
                        'error' => $exception->getMessage(),
                        'message' => null,
                        'turnstile' => $this->turnstile?->publicWidgetConfig() ?? [],
                        'values' => [
                            'username' => trim($this->stringBody($request, 'username')),
                            'email' => trim($this->stringBody($request, 'email')),
                        ],
                    ]
                ),
                422
            );
        }
    }

    /** @param array<string,string> $params */
    public function logout(
        Request $request,
        array $params = []
    ): Response {
        $clearCookie = $this->auth->logout(
            $request->cookie(
                AuthService::REMEMBER_COOKIE
            )
        );

        return Response::redirect('/login')
            ->withHeader(
                'Set-Cookie',
                $clearCookie
            );
    }

    /** @param array<string,string> $params */
    public function forgotForm(
        Request $request,
        array $params = []
    ): Response {
        return Response::html(
            $this->views->page(
                'auth.forgot',
                [
                    'pageTitle' => 'Parola Sıfırlama',
                    'csrf' => $this->csrf->token(),
                    'message' => null,
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function forgot(
        Request $request,
        array $params = []
    ): Response {
        $this->auth->requestPasswordReset(
            $this->stringBody($request, 'email')
        );

        return Response::html(
            $this->views->page(
                'auth.forgot',
                [
                    'pageTitle' => 'Parola Sıfırlama',
                    'csrf' => $this->csrf->token(),
                    'message' =>
                        'Hesap mevcutsa şifre sıfırlama e-postası gönderildi.',
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function resetForm(
        Request $request,
        array $params = []
    ): Response {
        $token = $request->query('token');
        $token = is_string($token) ? trim($token) : '';
        $tokenIsValid = $this->auth->isPasswordResetTokenValid(
            $token
        );

        return Response::html(
            $this->views->page(
                'auth.reset',
                [
                    'pageTitle' => 'Yeni Parola',
                    'csrf' => $this->csrf->token(),
                    'token' => $token,
                    'tokenValid' => $tokenIsValid,
                    'error' => !$tokenIsValid
                        ? 'Parola sıfırlama bağlantısı eksik veya geçersiz. Yeni bir bağlantı iste.'
                        : null,
                    'message' => null,
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function reset(
        Request $request,
        array $params = []
    ): Response {
        $token = $this->stringBody(
            $request,
            'token'
        );

        try {
            $this->auth->resetPassword(
                $token,
                $this->stringBody(
                    $request,
                    'password'
                )
            );

            return Response::html(
                $this->views->page(
                    'auth.reset',
                    [
                        'pageTitle' => 'Yeni Parola',
                        'csrf' => $this->csrf->token(),
                        'token' => '',
                        'tokenValid' => false,
                        'error' => null,
                        'message' =>
                            'Şifren güncellendi. Artık giriş yapabilirsin.',
                    ]
                )
            );
        } catch (AuthException $exception) {
            return Response::html(
                $this->views->page(
                    'auth.reset',
                    [
                        'pageTitle' => 'Yeni Parola',
                        'csrf' => $this->csrf->token(),
                        'token' => $token,
                        'tokenValid' => $this->auth->isPasswordResetTokenValid(
                            $token
                        ),
                        'error' => $exception->getMessage(),
                        'message' => null,
                    ]
                ),
                422
            );
        }
    }

    /** @param array<string,string> $params */
    public function verifyEmail(
        Request $request,
        array $params = []
    ): Response {
        $token = $request->query('token');

        if (!is_string($token) || $token === '') {
            return Response::html(
                $this->views->page(
                    'auth.message',
                    [
                        'pageTitle' => 'E-posta Doğrulama',
                        'title' => 'E-posta doğrulama',
                        'message' =>
                            'Doğrulama bağlantısı eksik veya geçersiz.',
                    ]
                ),
                422
            );
        }

        try {
            $this->auth->verifyEmail($token);

            return Response::html(
                $this->views->page(
                    'auth.message',
                    [
                        'pageTitle' => 'E-posta Doğrulama',
                        'title' => 'E-posta doğrulandı',
                        'message' =>
                            'E-posta adresin doğrulandı. Artık giriş yapabilirsin.',
                    ]
                )
            );
        } catch (AuthException $exception) {
            return Response::html(
                $this->views->page(
                    'auth.message',
                    [
                        'pageTitle' => 'E-posta Doğrulama',
                        'title' => 'E-posta doğrulama',
                        'message' => $exception->getMessage(),
                    ]
                ),
                422
            );
        }
    }

    /** @param array<string,string> $params */
    public function profile(
        Request $request,
        array $params = []
    ): Response {
        $user = $this->auth->currentUser();

        if ($user === null) {
            return Response::redirect('/login');
        }

        $discordState = $request->query('discord', '');
        return Response::html(
            $this->views->page(
                'auth.profile',
                [
                    'pageTitle' => 'Profilim',
                    'csrf' => $this->csrf->token(),
                    'user' => $user,
                    'profileSummary' => $this->profileSummary((int) ($user['id'] ?? 0)),
                    'settingsOpen' => $request->query('settings') === '1',
                    'message' => null,
                    'error' => null,
                    ...$this->discordProfileData((int) ($user['id'] ?? 0), is_string($discordState) ? $discordState : ''),
                    ...$this->googleProfileData((int) ($user['id'] ?? 0), $request->query('google')),
                    ...$this->githubProfileData((int) ($user['id'] ?? 0), $request->query('github')),
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function sessions(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return Response::redirect('/login');
        }
        return Response::html($this->views->page('auth.sessions', [
            'pageTitle' => 'Oturumlarım',
            'csrf' => $this->csrf->token(),
            'rememberedSessions' => $this->auth->rememberedSessions($userId, $request->cookie(AuthService::REMEMBER_COOKIE)),
            'sessionNotice' => match ((string) $request->query('sessions', '')) {
                'revoked' => 'Seçilen kalıcı oturum kapatıldı.',
                'revoked_all' => 'Tüm kalıcı oturumlar kapatıldı.',
                default => '',
            },
        ]));
    }

    /** @param array<string,string> $params */
    public function revokeSession(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return Response::redirect('/login');
        }
        $value = $request->body('session_id');
        $sessionId = is_string($value) && ctype_digit($value) ? (int) $value : 0;
        $current = $sessionId > 0 && $this->auth->revokeRememberedSession(
            $userId,
            $sessionId,
            $request->cookie(AuthService::REMEMBER_COOKIE)
        );
        $response = Response::redirect('/profile/sessions?sessions=revoked');
        return $current ? $response->withHeader('Set-Cookie', $this->auth->clearRememberCookie()) : $response;
    }

    /** @param array<string,string> $params */
    public function revokeAllSessions(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return Response::redirect('/login');
        }
        $this->auth->revokeAllRememberedSessions($userId);
        return Response::redirect('/profile/sessions?sessions=revoked_all')
            ->withHeader('Set-Cookie', $this->auth->clearRememberCookie());
    }

    /** @param array<string,string> $params */
    public function publicProfile(Request $request, array $params = []): Response
    {
        $username = (string) ($params['username'] ?? '');
        $profile = $this->users?->findPublicProfileByUsername($username);
        if ($profile === null || (string) ($profile['status'] ?? '') !== 'active') {
            throw new \Warext\MinecraftWeb\Http\HttpException(404, 'Bu oyuncu profili bulunamadı.', 'public_profile_not_found');
        }

        $viewer = $this->auth->currentUser();
        $isOwner = is_array($viewer)
            && strcasecmp((string) ($viewer['username'] ?? ''), (string) ($profile['username'] ?? '')) === 0;
        if ((int) ($profile['profile_public'] ?? 0) !== 1 && !$isOwner) {
            throw new \Warext\MinecraftWeb\Http\HttpException(404, 'Bu oyuncu profili bulunamadı.', 'public_profile_not_found');
        }

        return Response::html(
            $this->views->page(
                'auth.public-profile',
                [
                    'pageTitle' => (string) (($profile['display_name'] ?? '') ?: $profile['username']) . ' · Oyuncu Profili',
                    'publicProfile' => $profile,
                    'isProfileOwner' => $isOwner,
                ]
            )
        );
    }

    /** @param array<string,string> $params */
    public function discordStart(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null || $this->discordAccounts === null) {
            return Response::redirect('/login');
        }
        try {
            return Response::redirect($this->discordAccounts->authorizationUrl($userId));
        } catch (\Throwable) {
            return Response::redirect('/profile?discord=unavailable#profile-discord');
        }
    }

    /** @param array<string,string> $params */
    public function discordCallback(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null || $this->discordAccounts === null) {
            return Response::redirect('/login?discord=retry');
        }
        $oauthError = $request->query('error', '');
        if (is_string($oauthError) && $oauthError !== '') {
            return Response::redirect('/profile?discord=cancelled#profile-discord');
        }
        $state = $request->query('state', '');
        $code = $request->query('code', '');
        try {
            $this->discordAccounts->complete(
                $userId,
                is_string($state) ? $state : '',
                is_string($code) ? $code : ''
            );
            return Response::redirect('/profile?discord=connected#profile-discord');
        } catch (\InvalidArgumentException) {
            return Response::redirect('/profile?discord=invalid#profile-discord');
        } catch (\Throwable) {
            return Response::redirect('/profile?discord=failed#profile-discord');
        }
    }

    /** @param array<string,string> $params */
    public function discordUnlink(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null || $this->discordAccounts === null) {
            return Response::redirect('/login');
        }
        $this->discordAccounts->unlink($userId);
        return Response::redirect('/profile?discord=unlinked#profile-discord');
    }

    /** @param array<string,string> $params */
    public function socialStart(Request $request, array $params = []): Response
    {
        $provider = (string) ($params['provider'] ?? '');
        if ($this->socialLogin === null) {
            return Response::redirect('/login?social_error=unavailable');
        }
        try {
            return Response::redirect($this->socialLogin->authorizationUrl($provider, $this->auth->currentUserId()));
        } catch (\Throwable) {
            return Response::redirect($this->auth->currentUserId() === null
                ? '/login?social_error=unavailable'
                : '/profile?' . rawurlencode($provider) . '=unavailable#profile-' . rawurlencode($provider));
        }
    }

    /** @param array<string,string> $params */
    public function socialCallback(Request $request, array $params = []): Response
    {
        $provider = (string) ($params['provider'] ?? '');
        if ($this->socialLogin === null) {
            return Response::redirect('/login?social_error=unavailable');
        }
        $providerError = $request->query('error', '');
        if (is_string($providerError) && $providerError !== '') {
            $this->socialLogin->forgetState($provider);
            return $this->auth->currentUserId() !== null
                ? Response::redirect('/profile?' . rawurlencode($provider) . '=cancelled#profile-' . rawurlencode($provider))
                : Response::redirect('/login?social_error=cancelled');
        }
        $state = $request->query('state', '');
        $code = $request->query('code', '');
        try {
            $identity = $this->socialLogin->complete(
                $provider,
                is_string($state) ? $state : '',
                is_string($code) ? $code : ''
            );
            if ($identity['link_user_id'] !== null) {
                $userId = $this->auth->currentUserId();
                if ($userId === null || $userId !== $identity['link_user_id']) {
                    return Response::redirect('/login?social_error=link_session');
                }
                if ($provider === 'discord' && $this->discordIdentityAccounts !== null) {
                    $this->discordIdentityAccounts->link(
                        $userId,
                        $identity['subject'],
                        $identity['display_name'] !== '' ? $identity['display_name'] : 'Discord kullanıcısı'
                    );
                    return Response::redirect('/profile?discord=connected#profile-discord');
                }
                if ($provider === 'google' && $this->googleAccounts !== null) {
                    $this->googleAccounts->link($userId, $identity['subject'], $identity['email']);
                    return Response::redirect('/profile?google=connected#profile-google');
                }
                if ($provider === 'github' && $this->githubAccounts !== null) {
                    $this->githubAccounts->link($userId, $identity['subject'], $identity['email'], $identity['display_name']);
                    return Response::redirect('/profile?github=connected#profile-github');
                }
                return Response::redirect('/profile?' . rawurlencode($provider) . '=unavailable#profile-' . rawurlencode($provider));
            }

            $linkedUserId = match ($provider) {
                'discord' => $this->discordIdentityAccounts?->ownerOf($identity['subject']),
                'google' => $this->googleAccounts?->findUserIdBySubject($identity['subject']),
                'github' => $this->githubAccounts?->findUserIdBySubject($identity['subject']),
                default => null,
            };
            if ($linkedUserId === null) {
                return Response::redirect('/login?social_error=unlinked');
            }
            $requiresTwoFactor = $this->auth->loginLinkedSocialIdentity(
                $linkedUserId,
                $provider,
                $request->ip(),
                $request->userAgent()
            );
            return Response::redirect($requiresTwoFactor ? '/login/tfa' : '/profile');
        } catch (AuthException $exception) {
            return Response::redirect('/login?social_error=account_unavailable');
        } catch (\RuntimeException $exception) {
            $state = str_contains($exception->getMessage(), 'başka bir Warext hesabına bağlı')
                ? 'already_linked'
                : 'failed';
            $anchor = in_array($provider, ['discord', 'google', 'github'], true) ? $provider : 'google';
            return Response::redirect('/profile?' . $anchor . '=' . $state . '#profile-' . $anchor);
        } catch (\Throwable) {
            return Response::redirect('/login?social_error=failed');
        }
    }

    private function socialErrorText(mixed $code): ?string
    {
        if (!is_string($code)) {
            return null;
        }
        return [
            'unavailable' => 'Bu sosyal giriş sağlayıcısı henüz yapılandırılmadı.',
            'cancelled' => 'Sosyal giriş iptal edildi. İstersen tekrar deneyebilirsin.',
            'unlinked' => 'Bu sosyal hesap henüz Warext hesabına bağlanmadı. E-posta ve parola ile giriş yapıp Profil sayfasından bağla.',
            'link_session' => 'Hesap bağlantısı sırasında oturum sona erdi. Giriş yapıp tekrar dene.',
            'already_linked' => 'Bu sosyal hesap başka bir Warext hesabına bağlı.',
            'account_unavailable' => 'Warext hesabın giriş yapmaya uygun değil. E-posta ve parola ile giriş yap veya destek ekibine ulaş.',
            'failed' => 'Sosyal giriş tamamlanamadı. Biraz sonra yeniden dene veya e-posta ve parola ile giriş yap.',
        ][$code] ?? null;
    }

    /** @return array{discordConfigured:bool,discordAccount:array<string,mixed>|null,discordNotice:?string,discordNoticeKind:string,discordCallbackUri:string,discordLoginCallbackUri:string} */
    private function discordProfileData(int $userId, string $state): array
    {
        $notices = [
            'connected' => 'Discord hesabın Warext hesabına bağlandı.',
            'unlinked' => 'Discord hesabının bağlantısı kaldırıldı.',
            'cancelled' => 'Discord bağlantısı iptal edildi.',
            'invalid' => 'Discord bağlantı isteği geçersiz veya zaman aşımına uğradı. Tekrar dene.',
            'failed' => 'Discord hesabı bağlanamadı. Biraz sonra yeniden dene.',
            'unavailable' => 'Discord entegrasyonu henüz yapılandırılmadı.',
            'already_linked' => 'Bu Discord hesabı başka bir Warext hesabına bağlı.',
        ];
        return [
            'discordConfigured' => $this->discordAccounts?->configured() ?? false,
            'discordAccount' => $this->discordAccounts?->forUser($userId),
            'discordNotice' => $notices[$state] ?? null,
            'discordNoticeKind' => in_array($state, ['connected', 'unlinked'], true) ? 'success' : 'info',
            'discordCallbackUri' => $this->discordAccounts?->callbackUri() ?? '',
            'discordLoginCallbackUri' => $this->socialLogin?->callbackUri('discord') ?? '',
        ];
    }

    /** @return array{googleConfigured:bool,googleAccount:array<string,mixed>|null,googleNotice:?string,googleCallbackUri:string} */
    private function googleProfileData(int $userId, mixed $state): array
    {
        $code = is_string($state) ? $state : '';
        $notices = [
            'connected' => 'Google hesabın Warext hesabına bağlandı.',
            'unlinked' => 'Google hesabının bağlantısı kaldırıldı.',
            'cancelled' => 'Google bağlantısı iptal edildi.',
            'unavailable' => 'Google OAuth henüz yapılandırılmadı.',
            'already_linked' => 'Bu Google hesabı başka bir Warext hesabına bağlı.',
            'failed' => 'Google hesabı bağlanamadı. Biraz sonra yeniden dene.',
        ];
        return [
            'googleConfigured' => in_array('google', $this->socialLogin?->configuredProviders() ?? [], true),
            'googleAccount' => $this->googleAccounts?->forUser($userId),
            'googleNotice' => $notices[$code] ?? null,
            'googleCallbackUri' => $this->socialLogin?->callbackUri('google') ?? '',
        ];
    }

    /** @return array{githubConfigured:bool,githubAccount:array<string,mixed>|null,githubNotice:?string,githubCallbackUri:string} */
    private function githubProfileData(int $userId, mixed $state): array
    {
        $code = is_string($state) ? $state : '';
        $notices = [
            'connected' => 'GitHub hesabın Warext hesabına bağlandı.',
            'unlinked' => 'GitHub hesabının bağlantısı kaldırıldı.',
            'cancelled' => 'GitHub bağlantısı iptal edildi.',
            'unavailable' => 'GitHub OAuth henüz yapılandırılmadı.',
            'already_linked' => 'Bu GitHub hesabı başka bir Warext hesabına bağlı.',
            'failed' => 'GitHub hesabı bağlanamadı. Biraz sonra yeniden dene.',
        ];
        return [
            'githubConfigured' => in_array('github', $this->socialLogin?->configuredProviders() ?? [], true),
            'githubAccount' => $this->githubAccounts?->forUser($userId),
            'githubNotice' => $notices[$code] ?? null,
            'githubCallbackUri' => $this->socialLogin?->callbackUri('github') ?? '',
        ];
    }

    /** @param array<string,string> $params */
    public function githubUnlink(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return Response::redirect('/login');
        }
        $this->githubAccounts?->unlink($userId);
        return Response::redirect('/profile?github=unlinked#profile-github');
    }

    /** @param array<string,string> $params */
    public function googleUnlink(Request $request, array $params = []): Response
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            return Response::redirect('/login');
        }
        $this->googleAccounts?->unlink($userId);
        return Response::redirect('/profile?google=unlinked#profile-google');
    }

    /** @param array<string,string> $params */
    public function updateProfile(
        Request $request,
        array $params = []
    ): Response {
        $userId = $this->auth->currentUserId();

        if ($userId === null) {
            return Response::redirect('/login');
        }

        try {
            $this->auth->updateProfile(
                $userId,
                $this->nullableBody(
                    $request,
                    'display_name'
                ),
                $this->nullableBody(
                    $request,
                    'bio'
                ),
                $this->nullableBody(
                    $request,
                    'minecraft_username'
                ),
                $this->stringBody(
                    $request,
                    'profile_public'
                ) === '1'
            );

            $user = $this->auth->currentUser();

            return Response::html(
                $this->views->page(
                    'auth.profile',
                    [
                        'pageTitle' => 'Profilim',
                        'csrf' => $this->csrf->token(),
                        'user' => $user,
                        'profileSummary' => $this->profileSummary((int) ($user['id'] ?? 0)),
                        'message' => 'Profilin güncellendi.',
                        'error' => null,
                        ...$this->discordProfileData((int) ($user['id'] ?? 0), ''),
                    ]
                )
            );
        } catch (AuthException $exception) {
            return Response::html(
                $this->views->page(
                    'auth.profile',
                    [
                        'pageTitle' => 'Profilim',
                        'csrf' => $this->csrf->token(),
                        'user' => $this->auth->currentUser(),
                        'profileSummary' => $this->profileSummary($userId),
                        'message' => null,
                        'error' => $exception->getMessage(),
                        ...$this->discordProfileData($userId, ''),
                    ]
                ),
                422
            );
        }
    }

    /** @return array{orders:int,inventory_items:int,inventory_available:int} */
    private function profileSummary(int $userId): array
    {
        if ($userId <= 0) {
            return ['orders' => 0, 'inventory_items' => 0, 'inventory_available' => 0];
        }

        $orderCount = $this->orders?->countForUser($userId) ?? 0;
        $inventory = $this->inventory?->forUser($userId) ?? [];
        $available = 0;
        foreach ($inventory as $item) {
            if ((string) ($item['effective_status'] ?? $item['status'] ?? '') === 'available') {
                $available += max(0, (int) ($item['quantity_available'] ?? 0));
            }
        }
        return [
            'orders' => $orderCount,
            'inventory_items' => count($inventory),
            'inventory_available' => $available,
        ];
    }

    private function safeReturnPath(string $value): ?string
    {
        $value = trim($value);
        if ($value === '' || !str_starts_with($value, '/') || str_starts_with($value, '//')
            || str_contains($value, "\\") || preg_match('/[\r\n\x00-\x1F]/', $value) === 1) {
            return null;
        }
        return $value;
    }

    private function stringBody(
        Request $request,
        string $key
    ): string {
        $value = $request->body($key);

        return is_string($value) ? $value : '';
    }

    private function nullableBody(
        Request $request,
        string $key
    ): ?string {
        $value = $request->body($key);

        return is_string($value)
            ? $value
            : null;
    }
}
