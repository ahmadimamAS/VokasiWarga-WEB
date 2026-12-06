<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\JobApplication;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(): Response
    {
        $partner = request()->user();

        return Inertia::render('PartnerDashboard', [
            'courses' => Course::query()
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('partner_id')->orWhere('partner_id', $partner->id))
                ->orderBy('name')
                ->get(['id', 'name']),
            'ownedCourses' => $partner->courses()
                ->with([
                    'questions',
                    'materials:id,course_id,title,format,body,source_url,source_name,position',
                ])
                ->withCount(['enrollments', 'materials'])
                ->latest()
                ->get(),
            'statistics' => [
                'courses' => $partner->courses()->count(),
                'jobs' => $partner->jobListings()->count(),
                'applications' => JobApplication::whereHas('jobListing', fn ($query) => $query
                    ->where('partner_id', $partner->id)
                    ->where('created_by_role', 'partner'))->count(),
                'participants' => CourseEnrollment::whereIn('course_id', $partner->courses()->select('id'))->distinct('user_id')->count('user_id'),
            ],
            'jobs' => $partner->jobListings()
                ->where('created_by_role', 'partner')
                ->with('course:id,name')
                ->withCount('applications')
                ->latest()
                ->get(),
            'applications' => JobApplication::query()
                ->whereHas('jobListing', fn ($query) => $query
                    ->where('partner_id', $partner->id)
                    ->where('created_by_role', 'partner'))
                ->with([
                    'user' => fn ($query) => $query->withTrashed()->select([
                        'id', 'name', 'email', 'phone', 'domicile', 'primary_skill', 'birth_place', 'date_of_birth',
                    ]),
                    'jobListing:id,title,business_name',
                    'certificate:id,certificate_code,course_id',
                ])
                ->latest()
                ->get(),
        ]);
    }

    public function storeJob(Request $request): RedirectResponse
    {
        $validated = $this->validateJob($request);
        $validated['vacancies'] = $validated['vacancies'] ?? 1;
        $course = Course::query()
            ->whereKey($validated['course_id'])
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('partner_id')->orWhere('partner_id', $request->user()->id))
            ->exists();

        if (! $course) {
            throw ValidationException::withMessages(['course_id' => 'Pilih kelas yang masih aktif.']);
        }

        $request->user()->jobListings()->create([
            ...$validated,
            'created_by_role' => 'partner',
            'business_name' => $request->user()->business_name,
            'address' => $request->user()->business_address,
            'location' => $request->user()->domicile,
            'is_active' => true,
        ]);

        return back()->with('success', 'Lowongan berhasil diterbitkan.');
    }

    public function updateJob(Request $request, JobListing $jobListing): RedirectResponse
    {
        $this->assertOwns($request, $jobListing);
        $validated = $this->validateJob($request);
        $validated['vacancies'] = $validated['vacancies'] ?? 1;
        $course = Course::query()
            ->whereKey($validated['course_id'])
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('partner_id')->orWhere('partner_id', $request->user()->id))
            ->exists();

        if (! $course) {
            throw ValidationException::withMessages(['course_id' => 'Pilih kelas yang masih aktif.']);
        }

        $jobListing->update($validated);

        return back()->with('success', 'Informasi lowongan berhasil diperbarui.');
    }

    public function updateAvailability(Request $request, JobListing $jobListing): RedirectResponse
    {
        $this->assertOwns($request, $jobListing);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $jobListing->update($validated);

        return back()->with('success', $validated['is_active'] ? 'Lowongan dibuka kembali.' : 'Lowongan berhasil ditutup.');
    }

    public function destroyJob(Request $request, JobListing $jobListing): RedirectResponse
    {
        $this->assertOwns($request, $jobListing);
        $jobListing->delete();

        return back()->with('success', 'Lowongan berhasil dihapus.');
    }

    private function validateJob(Request $request): array
    {
        return $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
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
        ]);
    }

    private function assertOwns(Request $request, JobListing $jobListing): void
    {
        abort_unless(
            $jobListing->created_by_role === 'partner'
                && $jobListing->partner_id === $request->user()->id,
            404,
        );
    }
}
