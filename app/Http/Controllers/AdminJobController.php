<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminJobController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'partner_id' => ['nullable', 'integer', 'exists:users,id'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:2000'],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'employment_type' => ['nullable', 'string', 'max:80'],
            'vacancies' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'application_deadline' => ['nullable', 'date'],
            'daily_tasks' => ['required', 'string', 'max:3000'],
            'working_hours' => ['required', 'string', 'max:120'],
            'monthly_wage_min' => ['required', 'integer', 'min:0'],
            'monthly_wage_max' => ['required', 'integer', 'gte:monthly_wage_min'],
            'business_name' => ['required', 'string', 'max:160'],
            'address' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        if (! empty($validated['partner_id'])) {
            abort_unless(
                User::query()->whereKey($validated['partner_id'])->where('role', 'partner')->exists(),
                422,
                'Pilih akun mitra UMKM yang valid.',
            );
        }
        $validated['is_active'] = $validated['is_active'] ?? false;
        $validated['vacancies'] = $validated['vacancies'] ?? 1;
        $validated['created_by_role'] = 'admin';
        JobListing::create($validated);

        return back()->with('success', 'Lowongan berhasil dibuat.');
    }

    public function update(Request $request, JobListing $jobListing): RedirectResponse
    {
        $this->authorizeAdminCreatedJob($jobListing);
        $validated = $request->validate([
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:2000'],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'employment_type' => ['nullable', 'string', 'max:80'],
            'vacancies' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'application_deadline' => ['nullable', 'date'],
            'daily_tasks' => ['required', 'string', 'max:3000'],
            'working_hours' => ['required', 'string', 'max:120'],
            'monthly_wage_min' => ['required', 'integer', 'min:0'],
            'monthly_wage_max' => ['required', 'integer', 'gte:monthly_wage_min'],
            'business_name' => ['required', 'string', 'max:160'],
            'address' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:160'],
        ]);
        $validated['vacancies'] = $validated['vacancies'] ?? $jobListing->vacancies;

        $jobListing->update($validated);

        return back()->with('success', 'Informasi lowongan berhasil diperbarui.');
    }

    public function updateAvailability(Request $request, JobListing $jobListing): RedirectResponse
    {
        $this->authorizeAdminCreatedJob($jobListing);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $jobListing->update($validated);

        return back()->with('success', $validated['is_active'] ? 'Lowongan dipublikasikan.' : 'Lowongan dinonaktifkan.');
    }

    public function destroy(JobListing $jobListing): RedirectResponse
    {
        $this->authorizeAdminCreatedJob($jobListing);
        $jobListing->delete();

        return back()->with('success', 'Lowongan berhasil dihapus.');
    }

    private function authorizeAdminCreatedJob(JobListing $jobListing): void
    {
        abort_unless($jobListing->created_by_role === 'admin', 404);
    }
}
