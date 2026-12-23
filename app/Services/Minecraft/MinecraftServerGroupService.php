<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Minecraft;

use Warext\MinecraftWeb\Repositories\MinecraftServerRepository;

final class MinecraftServerGroupService
{
    public function __construct(private readonly MinecraftServerRepository $servers)
    {
    }

    /** @param array<string,mixed> $input */
    public function create(array $input): int
    {
        $key = strtolower(trim((string) ($input['group_key'] ?? '')));
        if (preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/', $key) !== 1) {
            throw new \InvalidArgumentException('Grup anahtarı küçük harf, sayı, tire veya alt çizgi içermelidir.');
        }
        if ($this->servers->groupKeyExists($key)) {
            throw new \InvalidArgumentException('Bu grup anahtarı zaten kullanılıyor.');
        }

        return $this->servers->createGroup($this->validate($input) + ['group_key' => $key]);
    }

    /** @param array<string,mixed> $input */
    public function update(int $id, array $input): void
    {
        if (!$this->servers->groupExists($id)) {
            throw new \InvalidArgumentException('Oyun grubu bulunamadı.');
        }

        $this->servers->updateGroup($id, $this->validate($input));
    }

    /** @param array<string,mixed> $input
     *  @return array{name:string,image_url:?string,sort_order:int,enabled:int}
     */
    private function validate(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('Oyun grubu adı 2–120 karakter olmalıdır.');
        }

        $image = trim((string) ($input['image_url'] ?? ''));
        if (mb_strlen($image) > 500) {
            throw new \InvalidArgumentException('Görsel yolu en fazla 500 karakter olabilir.');
        }
        if ($image !== '') {
            $decodedImage = rawurldecode($image);
            $localAsset = preg_match('#^/(?:assets|uploads)/[A-Za-z0-9._~!$&\'()*+,;=:@%/-]+$#', $image) === 1
                && !str_contains($decodedImage, '..')
                && !str_contains($decodedImage, '//')
                && !str_contains($decodedImage, '\\');
            $remoteImage = filter_var($image, FILTER_VALIDATE_URL) !== false
                && strtolower((string) parse_url($image, PHP_URL_SCHEME)) === 'https'
                && parse_url($image, PHP_URL_USER) === null
                && parse_url($image, PHP_URL_PASS) === null;
            if (!$localAsset && !$remoteImage) {
                throw new \InvalidArgumentException('Görsel için /assets veya /uploads yolu ya da HTTPS adresi kullan.');
            }
        }

        $sortOrder = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT);
        if ($sortOrder === false || $sortOrder < -10000 || $sortOrder > 10000) {
            throw new \InvalidArgumentException('Sıralama değeri -10000 ile 10000 arasında olmalıdır.');
        }

        return [
            'name' => $name,
            'image_url' => $image === '' ? null : $image,
            'sort_order' => $sortOrder,
            'enabled' => !empty($input['enabled']) ? 1 : 0,
        ];
    }
}
