<?php

namespace App\Http\Middleware;

use App\Enums\HrModule;
use App\Support\Features\ModuleFlags;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks a route when the installation has switched its HR module off.
 */
class EnsureModuleEnabled
{
    public function __construct(private readonly ModuleFlags $flags) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        $resolved = HrModule::tryFrom($module);

        abort_if($resolved !== null && $this->flags->disabled($resolved), 404);

        return $next($request);
    }
}
