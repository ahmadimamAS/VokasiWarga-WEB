<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:jobseeker,partner'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone', 'required_without:email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'domicile' => ['required', 'string', 'max:160'],
            'primary_skill' => ['nullable', 'string', 'max:120'],
            'business_name' => ['nullable', 'required_if:role,partner', 'string', 'max:160'],
            'business_address' => ['nullable', 'required_if:role,partner', 'string', 'max:255'],
        ]);

        $user = User::create([
            ...$validated,
            'is_active' => true,
            'is_verified' => true,
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route($user->role === 'partner' ? 'partner.index' : 'dashboard')
            ->with('success', 'Akun berhasil dibuat.');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'role' => ['required', 'in:jobseeker,partner,admin'],
        ]);

        $identifier = trim($validated['identifier']);
        $throttleKey = strtolower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'identifier' => 'Terlalu banyak percobaan masuk. Coba kembali dalam satu menit.',
            ]);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($identifier)])
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password) || $user->role !== $validated['role'] || ! $user->is_active) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'identifier' => 'Identitas, password, atau peran akun tidak sesuai.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route(match ($user->role) {
            'admin' => 'admin.index',
            'partner' => 'partner.index',
            default => 'dashboard',
        });
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
