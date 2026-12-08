<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Controllers\Web;

use Warext\MinecraftWeb\Http\HttpException;
use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;
use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;
use Warext\MinecraftWeb\Repositories\PageRepository;
use Warext\MinecraftWeb\Repositories\UserRepository;
use Warext\MinecraftWeb\Security\Csrf;
use Warext\MinecraftWeb\View\ViewRenderer;

final class PageController
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly ViewRenderer $views,
        private readonly Csrf $csrf,
        private readonly UserRepository $users,
        private readonly MinecraftServerRepository $minecraftServers
    ) {
    }

    /** @param array<string,string> $params */
    public function show(Request $request, array $params = []): Response
    {
        $slug = $params['slug'] ?? '';
        if (preg_match('/^[a-z0-9-]{1,160}$/', $slug) !== 1) {
            throw new HttpException(404, 'Page not found.', 'page_not_found');
        }

        $page = $this->pages->findPublishedBySlug($slug);
        if ($page === null) {
            throw new HttpException(404, 'Page not found.', 'page_not_found');
        }

        return Response::html(
            $this->views->page('pages.show', [
                'csrf' => $this->csrf->token(),
                'page' => $page,
                'pageTitle' => (string) $page['title'],
                'metaDescription' => (string) ($page['meta_description'] ?? ''),
            ])
        );
    }

    public function pro(Request $request, array $params = []): Response
    {
        $features = [
            'forum' => 'Forum ve öneri sistemi',
            'support' => 'Destek talepleri ve yardım merkezi',
            'player-activity' => 'Minecraft oyuncu etkinliği ve oturum geçmişi',
            'rewards' => 'Sandık oyunu, piyango, çekiliş ve ödül yönetimi',
            'daily-rewards' => 'Günlük ödül ve seri sistemi',
            'reward-definitions' => 'Ödül tanımları ve ödül havuzları',
            'coupons' => 'Kupon yönetimi',
            'gift-cards' => 'Hediye kartları',
            'wallet-transfers' => 'Oyuncular arası bakiye transferi',
            'command-templates' => 'Minecraft komut şablonları',
            'authme' => 'AuthMe bağlantısı',
            'luckperms' => 'LuckPerms eşitlemesi',
        ];
        $featureKey = is_string($request->query('feature')) ? $request->query('feature') : '';

        return Response::html($this->views->page('pages.pro', [
            'pageTitle' => 'Warext Pro',
            'metaDescription' => 'Warext Pro modülleri hakkında bilgi alın.',
            'premiumFeatures' => $features,
            'selectedFeature' => $features[$featureKey] ?? null,
        ]));
    }

    public function server(Request $request, array $params = []): Response
    {
        return Response::html(
            $this->views->page('server.index', [
                'csrf' => $this->csrf->token(),
                'pageTitle' => 'Minecraft Sunucusu',
                'metaDescription' => 'Minecraft sunucularının güncel durumunu, oyuncu sayısını ve katılım adreslerini görüntüle.',
                'servers' => $this->minecraftServers->publicEnabled(),
            ])
        );
    }

    public function members(Request $request, array $params = []): Response
    {
        $query = trim((string) $request->query('q', ''));
        $roleKey = trim((string) $request->query('group', ''));
        if (preg_match('/^[a-zA-Z0-9_-]{1,80}$/', $roleKey) !== 1) {
            $roleKey = '';
        }
        $pageValue = $request->query('page', '1');
        $page = is_numeric($pageValue) ? max(1, min(100000, (int) $pageValue)) : 1;
        $requestedPage = $page;
        $perPage = 24;
        $result = $this->users->publicMembers($query, $perPage, ($page - 1) * $perPage, $roleKey);
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));
        $page = min($page, $totalPages);
        if ($page !== $requestedPage) {
            $result = $this->users->publicMembers($query, $perPage, ($page - 1) * $perPage, $roleKey);
        }

        return Response::html(
            $this->views->page('members.index', [
                'pageTitle' => 'Topluluk Üyeleri',
                'metaDescription' => 'Warext topluluğundaki herkese açık üye profillerini keşfet.',
                'members' => $result['members'],
                'memberCount' => $result['total'],
                'memberQuery' => $query,
                'memberGroup' => $roleKey,
                'memberGroups' => $this->users->publicMemberGroups(),
                'memberPage' => $page,
                'memberTotalPages' => $totalPages,
            ])
        );
    }

    public function messages(Request $request, array $params = []): Response
    {
        return Response::html(
            $this->views->page('messages.index', [
                'csrf' => $this->csrf->token(),
                'pageTitle' => 'Mesajlar',
                'metaDescription' => 'Üye mesajları ve konuşmalar.',
            ])
        );
    }
}
