<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use InvalidArgumentException;
use Warext\MinecraftWeb\Auth\AuthService;
use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\DirectMessageRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\View\ViewRenderer;

final class DirectMessageController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly DirectMessageRepository $messages,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf
    ) {
    }

    /** @param array<string,string> $params */
    public function index(Request $request, array $params = []): Response
    {
        return Response::html($this->views->page('messages.index', [
            'pageTitle' => 'Mesajlar',
            'csrf' => $this->csrf->token(),
            'currentUserId' => $this->userId(),
            'conversations' => $this->messages->conversationsForUser($this->userId()),
            'error' => $this->errorMessage($request->query('error')),
        ]));
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $userId = $this->userId();
        $publicId = $this->publicId($params);
        $conversation = $this->messages->conversationForUser($publicId, $userId);
        if ($conversation === null) {
            throw new HttpException(404, 'Conversation not found.', 'private_message_not_found');
        }

        $this->messages->markRead((int) $conversation['id'], $userId);
        return Response::html($this->views->page('messages.show', [
            'pageTitle' => 'Mesajlar · ' . (string) $conversation['partner_name'],
            'csrf' => $this->csrf->token(),
            'conversation' => $conversation,
            'messages' => $this->messages->messages((int) $conversation['id']),
            'currentUserId' => $userId,
            'error' => $this->errorMessage($request->query('error')),
        ]));
    }

    /** @param array<string,string> $params */
    public function start(Request $request, array $params = []): Response
    {
        try {
            $publicId = $this->messages->startConversation(
                $this->userId(),
                (string) $request->body('recipient_username', ''),
                (string) $request->body('body', '')
            );
            return Response::redirect('/mesajlar/' . rawurlencode($publicId));
        } catch (InvalidArgumentException $exception) {
            return Response::redirect('/mesajlar?error=' . rawurlencode($exception->getMessage()));
        }
    }

    /** @param array<string,string> $params */
    public function send(Request $request, array $params = []): Response
    {
        $publicId = $this->publicId($params);
        try {
            $this->messages->sendToConversation(
                $publicId,
                $this->userId(),
                (string) $request->body('body', '')
            );
            return Response::redirect('/mesajlar/' . rawurlencode($publicId));
        } catch (InvalidArgumentException $exception) {
            return Response::redirect('/mesajlar/' . rawurlencode($publicId) . '?error=' . rawurlencode($exception->getMessage()));
        }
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
    private function publicId(array $params): string
    {
        $value = strtoupper(trim((string) ($params['id'] ?? '')));
        if (preg_match('/^[A-F0-9]{26}$/', $value) !== 1) {
            throw new HttpException(404, 'Conversation not found.', 'private_message_not_found');
        }
        return $value;
    }

    private function errorMessage(mixed $value): ?string
    {
        return match ((string) $value) {
            'recipient_invalid' => 'Kullanıcı adını kontrol edip tekrar dene.',
            'recipient_not_found' => 'Bu kullanıcı adına sahip etkin bir hesap bulunamadı.',
            'recipient_self' => 'Kendine mesaj gönderemezsin.',
            'message_empty' => 'Mesaj alanı boş bırakılamaz.',
            'message_too_long' => 'Mesaj en fazla 3.000 karakter olabilir.',
            'message_rate_limited' => 'Kısa sürede çok fazla mesaj gönderdin. Biraz sonra tekrar dene.',
            'conversation_not_found' => 'Bu konuşma bulunamadı veya erişim iznin yok.',
            default => null,
        };
    }
}
