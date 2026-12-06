<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    public function show(Course $course): Response
    {
        abort_unless($course->is_active, 404);
        abort_unless(! $course->partner_id || $course->partner()->withTrashed()->where('is_active', true)->exists(), 404);

        $user = request()->user();
        $user->enrollments()->firstOrCreate(
            ['course_id' => $course->id],
            ['status' => 'active', 'last_accessed_at' => now()],
        );
        $user->enrollments()->where('course_id', $course->id)->update(['last_accessed_at' => now()]);
        $materials = $course->materials()->get();
        $completedMaterialIds = $user->lessonCompletions()
            ->whereIn('course_material_id', $materials->pluck('id'))
            ->pluck('course_material_id');
        $allMaterialsCompleted = $materials->isNotEmpty()
            && $completedMaterialIds->unique()->count() === $materials->count();
        $questions = $allMaterialsCompleted
            ? $course->questions()->get(['id', 'course_id', 'question', 'options', 'position'])
            : collect();

        return Inertia::render('Learning', [
            'course' => $course->setRelation('materials', $materials)->setRelation('questions', $questions),
            'completedMaterialIds' => $completedMaterialIds,
            'allMaterialsCompleted' => $allMaterialsCompleted,
            'attemptsUsed' => $user->quizAttempts()->where('course_id', $course->id)->count(),
            'certificate' => $user->certificates()->where('course_id', $course->id)->first(),
        ]);
    }

    public function completeMaterial(Request $request, Course $course, CourseMaterial $courseMaterial): RedirectResponse
    {
        abort_unless(! $course->partner_id || $course->partner()->withTrashed()->where('is_active', true)->exists(), 404);
        abort_unless(
            $courseMaterial->course_id === $course->id
                && $course->is_active
                && $request->user()->enrollments()->where('course_id', $course->id)->exists(),
            404,
        );
        abort_unless($course->materials()->whereKey($courseMaterial->id)->exists(), 404);

        LessonCompletion::firstOrCreate(
            ['user_id' => $request->user()->id, 'course_material_id' => $courseMaterial->id],
            ['completed_at' => now()],
        );

        return back()->with('success', 'Materi ditandai selesai.');
    }

    public function submit(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_active, 404);
        abort_unless(! $course->partner_id || $course->partner()->withTrashed()->where('is_active', true)->exists(), 404);

        $materialIds = $course->materials()->pluck('id');
        $completedMaterials = $request->user()->lessonCompletions()
            ->whereIn('course_material_id', $materialIds)
            ->count('course_material_id');

        if ($materialIds->isEmpty() || $completedMaterials !== $materialIds->count()) {
            throw ValidationException::withMessages([
                'answers' => 'Selesaikan semua materi pembelajaran sebelum mengikuti kuis.',
            ]);
        }

        $questions = $course->questions()->get();
        abort_if($questions->isEmpty(), 422, 'Kuis belum tersedia untuk kelas ini.');

        $request->validate(['answers' => ['required', 'array', 'size:'.$questions->count()]]);
        $answers = $request->input('answers');
        $questionIds = $questions->pluck('id')->map(fn ($id) => (string) $id)->all();

        if (array_diff($questionIds, array_keys($answers)) || array_diff(array_keys($answers), $questionIds)) {
            throw ValidationException::withMessages(['answers' => 'Jawab semua pertanyaan pada kuis ini.']);
        }

        foreach ($questions as $question) {
            validator(
                ['answer' => $answers[$question->id]],
                ['answer' => ['required', 'string', 'in:'.implode(',', array_keys($question->options))]],
            )->validate();
        }

        $user = $request->user();
        $certificate = DB::transaction(function () use ($course, $questions, $answers, $user) {
            $lockedCourse = Course::query()->lockForUpdate()->findOrFail($course->id);
            $usedAttempts = QuizAttempt::query()
                ->where('course_id', $lockedCourse->id)
                ->where('user_id', $user->id)
                ->count();

            if ($user->certificates()->where('course_id', $lockedCourse->id)->exists()) {
                throw ValidationException::withMessages(['answers' => 'Kelas ini sudah lulus dan sertifikat telah diterbitkan.']);
            }

            if ($usedAttempts >= $lockedCourse->max_attempts) {
                throw ValidationException::withMessages(['answers' => 'Batas percobaan kuis untuk kelas ini sudah tercapai. Hubungi admin jika perlu bantuan.']);
            }

            $correctCount = $questions->filter(
                fn ($question) => $answers[$question->id] === $question->correct_option,
            )->count();
            $score = (int) round(($correctCount / $questions->count()) * 100);
            $passed = $score >= $lockedCourse->passing_score;

            QuizAttempt::create([
                'user_id' => $user->id,
                'course_id' => $lockedCourse->id,
                'attempt_number' => $usedAttempts + 1,
                'score' => $score,
                'passed' => $passed,
                'answers' => $answers,
            ]);

            $user->enrollments()->updateOrCreate(
                ['course_id' => $lockedCourse->id],
                ['status' => $passed ? 'completed' : 'active', 'last_accessed_at' => now()],
            );

            if (! $passed) {
                return null;
            }

            return Certificate::firstOrCreate(
                ['user_id' => $user->id, 'course_id' => $lockedCourse->id],
                [
                    'certificate_code' => 'VW-'.strtoupper(Str::random(4)).'-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
                    'issued_at' => now(),
                ],
            );
        });

        if ($certificate) {
            return redirect()->route('certificates.show', $certificate)->with('success', 'Selamat, kamu lulus dan sertifikat telah diterbitkan.');
        }

        $latestAttempt = $user->quizAttempts()->where('course_id', $course->id)->latest('id')->first();

        return back()->with('error', 'Nilai '.$latestAttempt->score.' belum mencapai KKM '.$course->passing_score.'. Kamu masih dapat mengulang kuis.');
    }
}
