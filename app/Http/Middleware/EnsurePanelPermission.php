<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate a panel page/action to a role permission, e.g. `sa_perm:tenants,edit`.
 * The Superadmin access tier always passes (see SuperAdmin::hasPanelPermission).
 * Someone without the Dashboard lands on the first page they do have.
 */
class EnsurePanelPermission
{
    public function handle(Request $request, Closure $next, string $module, string $action = 'view'): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active) {
            abort(403);
        }

        if ($user->hasPanelPermission($module, $action)) {
            return $next($request);
        }

        if ($request->routeIs('dashboard') && ($first = $user->firstPanelRoute())) {
            return redirect()->route($first);
        }

        abort(403, $request->routeIs('dashboard')
            ? 'Your role has no pages assigned yet. Ask a superadmin to give your role permissions.'
            : 'Your role does not have permission for this.');
    }
}
