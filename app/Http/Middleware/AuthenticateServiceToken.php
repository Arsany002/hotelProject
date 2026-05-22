<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates internal service-to-service calls (the Python AI microservice
 * calling back into Laravel for tool execution) using a shared bearer token.
 *
 * Compares with hash_equals to avoid timing attacks. If no token is configured
 * server-side the middleware rejects everything by default — fail-closed.
 */
class AuthenticateServiceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('ai.service_token', '');

        if ($expected === '') {
            return response()->json([
                'error' => 'AI_SERVICE_TOKEN not configured on the server.',
            ], 503);
        }

        $auth = $request->header('Authorization', '');
        $provided = '';
        if (is_string($auth) && str_starts_with($auth, 'Bearer ')) {
            $provided = substr($auth, 7);
        }
        // Also allow X-Service-Token for convenience.
        if ($provided === '') {
            $provided = (string) $request->header('X-Service-Token', '');
        }

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
