<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $data['username'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw new AuthenticationException('Username atau kata sandi tidak sesuai.');
        }

        $accessToken = $this->jwt->issueAccessToken($user);
        $refreshToken = $this->jwt->issueRefreshToken($user);

        return response()->json([
            'status' => 'success',
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => JwtService::ACCESS_TTL,
            'user' => [
                'id_user' => $user->id_user,
                'nama_lengkap' => $user->nama_lengkap,
                'username' => $user->username,
                'role' => $user->role,
                'id_cabang' => $user->id_cabang,
            ],
        ])->cookie('refresh_token', $refreshToken, JwtService::REFRESH_TTL / 60, '/', null, $request->isSecure(), true, false, 'Lax');
    }

    public function refresh(Request $request): JsonResponse
    {
        $refresh = $request->cookie('refresh_token') ?: $request->input('refresh_token');
        if (! $refresh) {
            throw new AuthenticationException('Refresh token tidak ditemukan.');
        }

        try {
            $payload = $this->jwt->decode((string) $refresh, 'refresh');
        } catch (Throwable $e) {
            throw new AuthenticationException($e->getMessage());
        }

        $user = User::findOrFail($payload['sub']);

        return response()->json([
            'status' => 'success',
            'access_token' => $this->jwt->issueAccessToken($user),
            'token_type' => 'Bearer',
            'expires_in' => JwtService::ACCESS_TTL,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json([
            'status' => 'success',
            'user' => [
                'id_user' => $u->id_user,
                'nama_lengkap' => $u->nama_lengkap,
                'username' => $u->username,
                'role' => $u->role,
                'id_cabang' => $u->id_cabang,
            ],
        ]);
    }

    public function logout(): JsonResponse
    {
        return response()->json(['status' => 'success', 'message' => 'Berhasil keluar.'])
            ->withoutCookie('refresh_token');
    }
}
