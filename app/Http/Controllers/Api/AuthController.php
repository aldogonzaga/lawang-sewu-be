<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function googleRedirect()
    {
        $url = Socialite::driver('google')
            ->stateless()
            ->redirect()
            ->getTargetUrl();

        return response()->json(['url' => $url]);
    }

    public function googleCallback(Request $request)
    {
        $googleUser = Socialite::driver('google')->stateless()->user();

        $email = strtolower(trim((string) $googleUser->getEmail()));

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user) {
            $baseUsername = Str::slug(Str::before($email, '@'), '_') ?: 'user';
            $username = $baseUsername;
            $suffix = 1;

            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . '_' . $suffix++;
            }

            $user = User::create([
                'name' => $googleUser->getName() ?: 'Pengunjung Google',
                'username' => $username,
                'email' => $email,
                'role' => 'visitor',
                'password' => Str::random(32),
            ]);
        }

        $accessToken = $user->createToken('visitor-google')->plainTextToken;

        return redirect()->away(
            rtrim(env('FRONTEND_URL'), '/')
            . '/#google-auth?token='
            . rawurlencode($accessToken)
        );
    }


    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $baseUsername = Str::slug(Str::before($validated['email'], '@'), '_');
        $username = $baseUsername ?: 'user';
        $suffix = 1;
        while (User::where('username', $username)->exists()) {
            $username = ($baseUsername ?: 'user') . '_' . $suffix++;
        }

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => $username,
            'email' => strtolower(trim($validated['email'])),
            'role' => 'visitor',
            'password' => $validated['password'],
        ]);

        $token = $user->createToken('visitor-web');

        return response()->json([
            'user' => $this->formatUser($user),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identifier = strtolower(trim($validated['identifier']));

        $user = User::whereRaw('LOWER(email) = ?', [$identifier])
            ->orWhereRaw('LOWER(username) = ?', [$identifier])
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'identifier' => ['Email/username atau password salah.'],
            ]);
        }

        $token = $user->createToken('visitor-web');

        return response()->json([
            'user' => $this->formatUser($user),
            'token' => $token,
        ]);
    }

    public function adminLogin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identifier = strtolower(trim($validated['identifier']));

        $user = User::whereRaw('LOWER(email) = ?', [$identifier])
            ->orWhereRaw('LOWER(username) = ?', [$identifier])
            ->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Username atau password salah.',
            ], 401);
        }

        if (!$user->isAdmin()) {
            return response()->json([
                'message' => 'Akun ini tidak memiliki akses admin.',
            ], 403);
        }

        $token = $user->createToken('admin-web');

        return response()->json([
            'user' => $this->formatUser($user),
            'token' => $token,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->attributes->get('api_token');
        if ($token) {
            $token->delete();
        }

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Masukkan email terdaftar Anda terlebih dahulu.',
            'email.email' => 'Format email tidak valid.',
        ]);

        return response()->json([
            'message' => 'Tautan reset password telah dikirim ke ' . trim($validated['email']) . '.',
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
        ];
    }
}

