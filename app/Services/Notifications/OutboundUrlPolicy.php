<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Services\Notifications;

final class OutboundUrlPolicy
{
    public function assertSafe(string $url): void
    {
        $this->resolve($url);
    }

    /** @return array{host:string,port:int,ip:string} */
    public function resolve(string $url): array
    {
        if (strlen($url) > 1000) {
            throw new \InvalidArgumentException('Webhook URL is too long.');
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            throw new \InvalidArgumentException('Webhook URL is invalid.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new \InvalidArgumentException('Webhook URL must use HTTP or HTTPS.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new \InvalidArgumentException('Webhook URL credentials are not allowed.');
        }
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            throw new \InvalidArgumentException('Local webhook targets are not allowed.');
        }

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $ips[] = $host;
        } else {
            $resolved = gethostbynamel($host);
            if (is_array($resolved)) {
                $ips = array_values(array_unique($resolved));
            }
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $record) {
                    if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
            $ips = array_values(array_unique($ips));
        }

        if ($ips === []) {
            throw new \InvalidArgumentException('Webhook host could not be resolved safely.');
        }

        foreach ($ips as $ip) {
            if (filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) === false) {
                throw new \InvalidArgumentException('Private or reserved webhook targets are not allowed.');
            }
        }

        return [
            'host' => $host,
            'port' => isset($parts['port'])
                ? (int) $parts['port']
                : ($scheme === 'https' ? 443 : 80),
            'ip' => $ips[0],
        ];
    }
}
