<?php

namespace App\Http\Middleware;

use App\Services\Auth\ModulePermissionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces per-module Read-Only (view) or CRUD (manage) access across HTTP and Livewire requests.
 */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $moduleKey, string $mode = 'view'): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if ($mode === 'manage') {
            ModulePermissionService::authorizeManage($user, $moduleKey);
        } else {
            ModulePermissionService::authorizeView($user, $moduleKey);
        }

        return $next($request);
    }
}
