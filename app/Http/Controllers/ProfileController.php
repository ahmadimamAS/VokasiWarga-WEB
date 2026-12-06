<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(): Response
    {
        $user = request()->user();

        return Inertia::render('Profile', [
            'certificates' => $user->certificates()->with('course:id,name,category')->latest('issued_at')->get(),
            'applications' => $user->jobApplications()->with([
                'jobListing' => fn ($query) => $query->withTrashed()->select(['id', 'business_name', 'title', 'location']),
            ])->latest()->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'birth_place' => ['required', 'string', 'max:120'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'domicile' => ['required', 'string', 'max:160'],
            'primary_skill' => ['required', 'string', 'max:120'],
        ]);

        $request->user()->update($validated);

        return back()->with('success', 'Profil pencari kerja berhasil diperbarui.');
    }
}
