<?php

namespace App\Http\Middleware;

use App\Enums\HrModule;
use App\Support\Features\ModuleFlags;
use App\Support\Features\ModuleUsage;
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

        if ($resolved !== null) {
            app(ModuleUsage::class)->touch($resolved);
        }

        return $next($request);
    }
}
