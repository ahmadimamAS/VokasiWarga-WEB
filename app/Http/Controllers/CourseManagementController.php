<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseMaterial;
use App\Models\JobApplication;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CourseManagementController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->courseRules());
        $partnerId = $request->user()->role === 'partner'
            ? $request->user()->id
            : ($validated['partner_id'] ?? null);

        if ($partnerId && ! User::query()->whereKey($partnerId)->where('role', 'partner')->exists()) {
            throw ValidationException::withMessages(['partner_id' => 'Pilih akun mitra UMKM yang valid.']);
        }

        $thumbnailPath = $request->file('thumbnail')?->store('course-thumbnails', 'public');
        unset($validated['partner_id'], $validated['thumbnail']);
        Course::create([
            ...$validated,
            'partner_id' => $partnerId,
            'created_by_role' => $request->user()->role,
            'thumbnail_path' => $thumbnailPath,
            'slug' => $this->uniqueSlug($validated['name']),
            'is_active' => $validated['is_active'] ?? false,
        ]);

        if ($request->user()->role === 'admin') {
            return back();
        }

        return back()->with('success', 'Kelas pelatihan berhasil dibuat.');
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $validated = $request->validate($this->courseRules(true));

        if (isset($validated['name'])) {
            $validated['slug'] = $this->uniqueSlug($validated['name'], $course->id);
        }

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail_path'] = $request->file('thumbnail')->store('course-thumbnails', 'public');
        }

        unset($validated['thumbnail']);
        if ($request->user()->role === 'partner') {
            unset($validated['partner_id']);
        } elseif (! empty($validated['partner_id']) && ! User::query()
            ->whereKey($validated['partner_id'])
            ->where('role', 'partner')
            ->exists()) {
            throw ValidationException::withMessages(['partner_id' => 'Pilih akun mitra UMKM yang valid.']);
        }

        $course->update($validated);

        return back()->with('success', 'Informasi kelas berhasil diperbarui.');
    }

    public function updateAvailability(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);

        $course->update($validated);

        return back()->with('success', $validated['is_active'] ? 'Kelas berhasil dipublikasikan.' : 'Kelas berhasil dinonaktifkan.');
    }

    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $course->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }

    public function participants(Request $request, Course $course): JsonResponse
    {
        $this->authorizeCourse($request, $course);
        $materialIds = $course->materials()->pluck('id');
        $enrollments = CourseEnrollment::query()
            ->where('course_id', $course->id)
            ->with('user:id,name,email,phone,domicile,primary_skill')
            ->latest()
            ->get();
        $participants = [];

        foreach ($enrollments as $enrollment) {
            $completedMaterials = $enrollment->user->lessonCompletions()
                ->whereIn('course_material_id', $materialIds)
                ->count();

            $participants[] = [
                'user' => $enrollment->user,
                'status' => $enrollment->status,
                'last_accessed_at' => $enrollment->last_accessed_at,
                'completed_materials' => $completedMaterials,
                'total_materials' => $materialIds->count(),
                'progress_percent' => $materialIds->isEmpty()
                    ? 0
                    : (int) round(($completedMaterials / $materialIds->count()) * 100),
                'quiz_attempts' => $enrollment->user->quizAttempts()
                    ->where('course_id', $course->id)
                    ->latest()
                    ->get(['attempt_number', 'score', 'passed', 'created_at']),
            ];
        }

        return response()->json([
            'course' => ['id' => $course->id, 'name' => $course->name],
            'participants' => $participants,
        ]);
    }

    public function storeMaterial(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $validated = $this->validateMaterial($request);
        $validated['position'] = ($course->materials()->max('position') ?? 0) + 1;
        $course->materials()->create($validated);

        return back()->with('success', 'Materi berhasil ditambahkan ke kelas.');
    }

    public function updateMaterial(Request $request, CourseMaterial $courseMaterial): RedirectResponse
    {
        $this->authorizeCourse($request, $courseMaterial->course);
        $courseMaterial->update($this->validateMaterial($request));
        $courseMaterial->completions()->delete();

        return back()->with('success', 'Materi diperbarui dan progres terkait direset.');
    }

    public function destroyMaterial(Request $request, CourseMaterial $courseMaterial): RedirectResponse
    {
        $this->authorizeCourse($request, $courseMaterial->course);
        $courseMaterial->delete();

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    public function storeQuestion(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeCourse($request, $course);
        $validated = $this->validateQuestion($request);
        $validated['position'] = ($course->questions()->max('position') ?? 0) + 1;
        $course->questions()->create($validated);

        return back()->with('success', 'Pertanyaan kuis berhasil ditambahkan.');
    }

    public function updateQuestion(Request $request, QuizQuestion $quizQuestion): RedirectResponse
    {
        $this->authorizeCourse($request, $quizQuestion->course);
        $quizQuestion->update($this->validateQuestion($request, true, $quizQuestion));

        return back()->with('success', 'Pertanyaan kuis berhasil diperbarui.');
    }

    public function destroyQuestion(Request $request, QuizQuestion $quizQuestion): RedirectResponse
    {
        $this->authorizeCourse($request, $quizQuestion->course);
        $quizQuestion->delete();

        return back()->with('success', 'Pertanyaan kuis berhasil dihapus.');
    }

    public function updateApplication(Request $request, JobApplication $jobApplication): RedirectResponse
    {
        $jobListing = $jobApplication->jobListing;
        abort_unless(
            $jobListing
                && $jobListing->created_by_role === 'partner'
                && $jobListing->partner_id === $request->user()->id,
            404,
        );
        $validated = $request->validate(['status' => ['required', 'in:processing,accepted,rejected']]);
        $jobApplication->update([...$validated, 'status_updated_at' => now()]);

        return back()->with('success', 'Keputusan lamaran berhasil disimpan.');
    }

    private function courseRules(bool $sometimes = false): array
    {
        $required = $sometimes ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:180'],
            'category' => [$required, 'string', 'max:120'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:20'],
            'description' => [$required, 'string', 'max:5000'],
            'lesson_title' => [$required, 'string', 'max:180'],
            'practice_points' => [$required, 'array', 'min:1', 'max:12'],
            'practice_points.*' => ['required', 'string', 'max:500'],
            'duration_minutes' => [$required, 'integer', 'min:1', 'max:65535'],
            'level' => [$required, 'string', 'max:80'],
            'passing_score' => [$required, 'integer', 'min:0', 'max:100'],
            'max_attempts' => [$required, 'integer', 'min:1', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'partner_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'thumbnail' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ];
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

    private function validateQuestion(Request $request, bool $sometimes = false, ?QuizQuestion $question = null): array
    {
        $required = $sometimes ? 'sometimes' : 'required';
        $validated = $request->validate([
            'question' => [$required, 'string', 'max:2000'],
            'options' => [$required, 'array', 'min:2', 'max:6'],
            'options.*' => ['required', 'string', 'max:500'],
            'correct_option' => [$required, 'string', 'max:10'],
            'position' => ['sometimes', 'integer', 'min:1', 'max:65535'],
        ]);

        $options = $validated['options'] ?? $question?->options;
        $correctOption = $validated['correct_option'] ?? $question?->correct_option;

        if ($options && $correctOption && ! \array_key_exists($correctOption, $options)) {
            throw ValidationException::withMessages(['correct_option' => 'Jawaban benar harus sesuai dengan salah satu pilihan.']);
        }

        return $validated;
    }

    private function authorizeCourse(Request $request, Course $course): void
    {
        abort_unless(
            ($request->user()->role === 'admin' && $course->created_by_role === 'admin')
                || ($request->user()->role === 'partner' && $course->partner_id === $request->user()->id),
            404,
        );
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'kelas';
        $slug = $base;
        $suffix = 1;

        while (Course::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
