<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\NotificationRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\Services\Notifications\NotificationService;
use Warext\MinecraftWeb\View\ViewRenderer;

final class NotificationController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly NotificationRepository $notifications,
        private readonly NotificationService $service,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        $userId = $this->userId();
        $preferences = $this->notifications->preferencesForUser($userId);
        $global = ['in_app' => true, 'email' => false];
        foreach ($preferences as $preference) {
            if ((string) $preference['event_type'] === '*'
                && array_key_exists((string) $preference['channel'], $global)) {
                $global[(string) $preference['channel']] = (int) $preference['enabled'] === 1;
            }
        }

        return Response::html(
            $this->views->page('notifications.index', [
                'pageTitle' => 'Bildirimler',
                'csrf' => $this->csrf->token(),
                'notifications' => $this->notifications->forUser($userId, 100),
                'unreadCount' => $this->notifications->unreadCount($userId),
                'preferences' => $global,
            ])
        );
    }

    /** @param array<string,string> $params */
    public function markRead(Request $request, array $params = []): Response
    {
        $this->notifications->markRead($this->userId(), $this->routeId($params));
        return Response::redirect('/bildirimler');
    }

    /** @param array<string,string> $params */
    public function markAllRead(Request $request, array $params = []): Response
    {
        $this->notifications->markAllRead($this->userId());
        return Response::redirect('/bildirimler');
    }

    /** @param array<string,string> $params */
    public function savePreferences(Request $request, array $params = []): Response
    {
        $this->service->setGlobalPreferences(
            $this->userId(),
            $this->bool($request->body('in_app')),
            $this->bool($request->body('email'))
        );
        return Response::redirect('/bildirimler');
    }

    private function userId(): int
    {
        $userId = $this->auth->currentUserId();
        if ($userId === null) {
            throw new HttpException(401, 'Authentication required.', 'auth_required');
        }
        return $userId;
    }

    /** @param array<string,string> $params */
    private function routeId(array $params): int
    {
        $value = $params['id'] ?? '';
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new HttpException(404, 'Notification not found.', 'notification_not_found');
        }
        return (int) $value;
    }

    private function bool(mixed $value): bool
    {
        return in_array($value, ['1', 1, true, 'on', 'yes'], true);
    }
}
