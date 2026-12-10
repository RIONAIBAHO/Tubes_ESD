<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class JwtAuthenticate
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            throw new AuthenticationException('Token autentikasi tidak ditemukan.');
        }

        try {
            $payload = $this->jwt->decode($token, 'access');
        } catch (Throwable $e) {
            throw new AuthenticationException($e->getMessage());
        }

        $user = User::find($payload['sub'] ?? null);
        if (! $user) {
            throw new AuthenticationException('Pengguna tidak ditemukan.');
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
