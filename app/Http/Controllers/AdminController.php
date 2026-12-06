<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseMaterial;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin', [
            'courses' => Course::query()->with(['materials', 'questions', 'partner:id,name,business_name'])->withCount('questions')->orderBy('name')->get(),
            'jobs' => JobListing::query()->with('partner:id,name,business_name')->withCount('applications')->latest()->get(),
            'users' => User::query()->orderBy('role')->orderBy('name')->get([
                'id', 'name', 'email', 'phone', 'role', 'domicile', 'primary_skill',
                'business_name', 'business_address', 'is_active', 'is_verified',
                'deactivation_reason', 'deactivated_at', 'created_at',
            ]),
            'statistics' => [
                'jobseekers' => User::query()->where('role', 'jobseeker')->count(),
                'partners' => User::query()->where('role', 'partner')->count(),
                'jobs' => JobListing::query()->count(),
                'courses' => Course::query()->count(),
                'published_courses' => Course::query()->where('is_active', true)->count(),
                'participants' => CourseEnrollment::query()->count(),
                'applications' => JobApplication::query()->count(),
                'accepted_applications' => JobApplication::query()->where('status', 'accepted')->count(),
                'rejected_applications' => JobApplication::query()->where('status', 'rejected')->count(),
            ],
            'applications' => JobApplication::query()
                ->with([
                    'user' => fn ($query) => $query->withTrashed()->select(['id', 'name', 'phone', 'email']),
                    'jobListing' => fn ($query) => $query->withTrashed()->select(['id', 'business_name', 'title', 'created_by_role']),
                    'certificate:id,certificate_code',
                ])
                ->latest()
                ->get(),
            'news' => NewsArticle::query()->with('author:id,name')->latest()->get(),
            'statuses' => [
                ['value' => 'sent', 'label' => 'Menunggu'],
                ['value' => 'processing', 'label' => 'Sedang diproses'],
                ['value' => 'accepted', 'label' => 'Diterima'],
                ['value' => 'rejected', 'label' => 'Tidak diterima'],
            ],
        ]);
    }

    public function updateQuizSettings(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeAdminCreatedCourse($course);
        $validated = $request->validate([
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:255'],
        ]);

        $course->update($validated);

        return back()->with('success', 'Pengaturan KKM dan percobaan kuis berhasil diperbarui.');
    }

    public function storeMaterial(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeAdminCreatedCourse($course);
        $validated = $this->validateMaterial($request);
        $position = ($course->materials()->max('position') ?? 0) + 1;

        $course->materials()->create([...$validated, 'position' => $position]);

        return back()->with('success', 'Materi berhasil ditambahkan ke kelas.');
    }

    public function updateMaterial(Request $request, CourseMaterial $courseMaterial): RedirectResponse
    {
        $this->authorizeAdminCreatedCourse($courseMaterial->course);
        $validated = $this->validateMaterial($request);

        $courseMaterial->update($validated);
        $courseMaterial->completions()->delete();

        return back()->with('success', 'Materi diperbarui. Progres belajar materi ini direset agar peserta mempelajari versi terbaru.');
    }

    public function destroyMaterial(CourseMaterial $courseMaterial): RedirectResponse
    {
        $this->authorizeAdminCreatedCourse($courseMaterial->course);
        $courseMaterial->delete();

        return back()->with('success', 'Materi berhasil dihapus dari kelas.');
    }

    public function destroyCourse(Course $course): RedirectResponse
    {
        $this->authorizeAdminCreatedCourse($course);
        $course->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }

    public function updateApplication(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        abort_unless($jobApplication->jobListing?->created_by_role === 'admin', 404);
        $validated = $request->validate([
            'status' => ['required', 'in:sent,processing,interview,accepted,rejected'],
        ]);

        $jobApplication->update([...$validated, 'status_updated_at' => now()]);

        return back()->with('success', 'Status lamaran berhasil diperbarui.');
    }

    private function validateMaterial(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'format' => ['required', 'in:article,video'],
            'body' => ['nullable', 'required_if:format,article', 'string', 'max:20000'],
            'source_url' => ['nullable', 'required_if:format,video', 'url', 'max:2048'],
            'source_name' => ['nullable', 'string', 'max:160'],
        ]);
    }

    private function authorizeAdminCreatedCourse(Course $course): void
    {
        abort_unless($course->created_by_role === 'admin', 404);
    }
}
