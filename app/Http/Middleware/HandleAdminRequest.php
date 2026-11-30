<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleAdminRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('admin');

        if (! $user || ! $user->is_admin) {
            if ($request->expectsJson()) {
                abort(403, 'Administrator access required.');
            }

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Administrator access is required.']);
        }

        return $next($request);
    }
}
