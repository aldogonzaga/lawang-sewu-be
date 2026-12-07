<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->bearerToken();

        if (!$plainToken) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $record = ApiToken::with('user')
            ->where('token', hash('sha256', $plainToken))
            ->first();

        if (!$record || !$record->user || ($record->expires_at && $record->expires_at->isPast())) {
            return response()->json(['message' => 'Token tidak valid atau sudah kedaluwarsa.'], 401);
        }

        $record->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->attributes->set('api_token', $record);
        $request->setUserResolver(fn () => $record->user);
        Auth::setUser($record->user);

        return $next($request);
    }
}

