<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Http\Middleware;

use Warext\MinecraftWeb\Http\Request;
use Warext\MinecraftWeb\Http\Response;

interface MiddlewareInterface
{
    /** @param callable(Request):Response $next */
    public function process(Request $request, callable $next): Response;
}
