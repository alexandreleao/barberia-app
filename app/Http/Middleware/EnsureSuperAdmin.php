<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Autenticação necessária.',
                ], 401);
            }

            return redirect('/');
        }

        if ($user->platform_role !== 'super_admin') {
            abort(403, 'Acesso restrito ao superadministrador da plataforma.');
        }

        return $next($request);
    }
}
