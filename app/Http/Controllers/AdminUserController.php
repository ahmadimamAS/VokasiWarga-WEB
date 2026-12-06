<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->userRules());

        if (empty($validated['email']) && empty($validated['phone'])) {
            throw ValidationException::withMessages(['email' => 'Pengguna harus memiliki email atau nomor HP.']);
        }

        unset($validated['password_confirmation']);
        User::create([
            ...$validated,
            'is_active' => $validated['is_active'] ?? true,
            'is_verified' => true,
        ]);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'partner', 403, 'Profil mitra hanya dapat dikelola oleh mitra sendiri.');
        abort_if($request->hasAny(['role', 'is_active', 'is_verified']), 403, 'Role dan status akun hanya dapat diubah melalui aksi khusus.');
        $validated = $request->validate($this->userRules($user));
        $newRole = $validated['role'] ?? $user->role;
        $willBeActive = $validated['is_active'] ?? $user->is_active;

        abort_if(
            $user->is($request->user()) && ($newRole !== 'admin' || ! $willBeActive),
            422,
            'Admin tidak dapat menurunkan atau menonaktifkan akun yang sedang digunakan.',
        );

        if ($user->role === 'admin' && $user->is_active && ($newRole !== 'admin' || ! $willBeActive)) {
            $this->ensureAnotherActiveAdminExists($user);
        }

        if (($validated['email'] ?? $user->email) === null && ($validated['phone'] ?? $user->phone) === null) {
            throw ValidationException::withMessages(['email' => 'Pengguna harus memiliki email atau nomor HP.']);
        }

        $role = $validated['role'] ?? $user->role;
        $validated['is_verified'] = $role === 'partner'
            ? true
            : false;
        unset($validated['password_confirmation']);
        $user->update($validated);

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'partner', 404);
        abort_if($user->is($request->user()), 422, 'Akun admin yang sedang digunakan tidak dapat dinonaktifkan.');
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $user->update([
            'is_active' => false,
            'deactivation_reason' => $validated['reason'],
            'deactivated_at' => now(),
        ]);

        return back()->with('success', 'Akun mitra dinonaktifkan dan alasan tersimpan.');
    }

    public function activate(User $user): RedirectResponse
    {
        abort_unless($user->role === 'partner', 404);
        $user->update([
            'is_active' => true,
            'deactivation_reason' => null,
            'deactivated_at' => null,
        ]);

        return back()->with('success', 'Akun mitra berhasil diaktifkan kembali.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'partner', 403, 'Mitra dinonaktifkan melalui aksi status dengan alasan, bukan dihapus.');
        abort_if($user->is($request->user()), 422, 'Akun admin yang sedang digunakan tidak dapat dihapus.');

        if ($user->role === 'admin') {
            $this->ensureAnotherActiveAdminExists($user);
        }

        $user->delete();

        return back()->with('success', 'Akun pengguna berhasil dihapus tanpa menghapus data historis.');
    }

    private function ensureAnotherActiveAdminExists(User $user): void
    {
        $otherActiveAdmins = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count();

        abort_if($otherActiveAdmins === 0, 422, 'Admin aktif terakhir tidak dapat diturunkan perannya.');
    }

    private function userRules(?User $user = null): array
    {
        $ignore = $user?->id;

        return [
            'name' => [$user ? 'sometimes' : 'required', 'string', 'max:120'],
            'role' => [$user ? 'prohibited' : 'required', 'in:jobseeker,partner,admin'],
            'email' => $user
                ? ['sometimes', 'nullable', 'email', 'max:255', 'unique:users,email,'.$ignore]
                : ['nullable', 'required_without:phone', 'email', 'max:255', 'unique:users,email'],
            'phone' => $user
                ? ['sometimes', 'nullable', 'string', 'max:30', 'unique:users,phone,'.$ignore]
                : ['nullable', 'required_without:email', 'string', 'max:30', 'unique:users,phone'],
            'password' => [$user ? 'sometimes' : 'required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => [$user ? 'sometimes' : 'required', 'string'],
            'domicile' => [$user ? 'sometimes' : 'required', 'string', 'max:160'],
            'primary_skill' => ['sometimes', 'nullable', 'string', 'max:120'],
            'business_name' => ['sometimes', 'nullable', 'required_if:role,partner', 'string', 'max:160'],
            'business_address' => ['sometimes', 'nullable', 'required_if:role,partner', 'string', 'max:255'],
            'is_active' => ['prohibited'],
            'is_verified' => ['prohibited'],
        ];
    }
}
