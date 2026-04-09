<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * MODUL 1: Authentication Controller
 * 
 * MASALAH YANG ADA:
 * 1. Tidak ada tracking login attempts - brute force attack possible
 * 2. Tidak ada lockout mechanism
 * 3. Session tidak ter-bind dengan device
 * 4. Validasi hanya di controller, tidak di domain model
 * 5. Tidak ada audit trail
 */
class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

        // Mencegah brute force
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            Log::warning('Terdeteksi serangan brute force pada login', ['ip' => $request->ip(), 'email' => $request->email]);
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json([
                'error' => "Terlalu banyak percobaan. Silakan coba lagi dalam {$seconds} detik."
            ], 429);
        }

        $credentials = $request->only('email', 'password');

        if (!Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey);
            Log::warning('Percobaan login gagal', ['ip' => $request->ip(), 'email' => $request->email]);
            return response()->json([
                'error' => 'Kredensial tidak valid'
            ], 401);
        }

        RateLimiter::clear($throttleKey);

        // Regenerasi sesi dan bind ke info device
        $request->session()->regenerate();
        $request->session()->put('device_fingerprint', md5($request->userAgent() . $request->ip()));

        $user = Auth::user();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);

        // Idealnya logika ini berada di AuthService atau User factory method
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        Auth::login($user);
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user
        ]);
    }

    public function logout(Request $request)
    {
        if ($request->user()) {
            $request->user()->currentAccessToken()->delete();
        }
        
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }
}
