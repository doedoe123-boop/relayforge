<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyRelayForgeApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = (string) config('relayforge.api_key');
        $providedKey = (string) $request->header('X-RelayForge-Key');

        if ($configuredKey === '' || ! hash_equals($configuredKey, $providedKey)) {
            return response()->json([
                'message' => 'Invalid API key.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
