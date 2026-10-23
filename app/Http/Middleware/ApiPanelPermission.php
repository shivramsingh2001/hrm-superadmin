<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** e.g. api.sa_perm:tenants,edit — same rule as the web panel's sa_perm. */
class ApiPanelPermission
{
    public function handle(Request $request, Closure $next, string $module, string $action = 'view'): Response
    {
        $user = $request->user();
        if ($user && $user->is_active && $user->hasPanelPermission($module, $action)) {
            return $next($request);
        }

        return response()->json(['error' => [
            'code' => 'insufficient_permission',
            'message' => 'Your role does not have permission for this.',
        ]], 403);
    }
}
