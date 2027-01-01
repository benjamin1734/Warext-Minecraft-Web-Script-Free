<?php
declare(strict_types=1);
namespace Warext\MinecraftWeb\Services;

use Warext\MinecraftWeb\Http\Request;

require_once __DIR__ . '/PermissionPolicyBase.php';

final class PermissionPolicy
{
    /** @return list<string> */
    public static function required(string $legacyKey, Request $request): array
    {
        if ($legacyKey === 'minecraft.commands.manage' && rtrim($request->path(), '/') === '/admin/minecraft/queue') {
            return [$request->method() === 'GET' || $request->method() === 'HEAD' ? 'minecraft.queue.process' : 'minecraft.queue.process'];
        }
        return PermissionPolicyBase::required($legacyKey, $request);
    }
}