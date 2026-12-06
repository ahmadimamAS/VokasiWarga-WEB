<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\JobApplication;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CertificateController extends Controller
{
    public function show(Certificate $certificate): Response
    {
        abort_unless($certificate->user_id === request()->user()->id, 404);

        return Inertia::render('Certificate', [
            'certificate' => $certificate->load('course:id,name,category'),
            'jobs' => JobListing::query()
                ->where('is_active', true)
                ->where('course_id', $certificate->course_id)
                ->withExists(['applications as already_applied' => fn ($query) => $query->where('user_id', request()->user()->id)])
                ->get(),
        ]);
    }

    public function apply(Request $request, JobListing $jobListing): RedirectResponse
    {
        abort_unless($jobListing->is_active, 404);
        abort_unless(
            ! $jobListing->application_deadline || $jobListing->application_deadline->isFuture(),
            422,
            'Batas waktu pendaftaran lowongan ini telah berakhir.',
        );
        abort_unless(! $jobListing->partner_id || $jobListing->partner()->withTrashed()->where('is_active', true)->exists(), 404);

        $user = $request->user();
        if (! filled($user->name)
            || ! filled($user->birth_place)
            || ! filled($user->date_of_birth)
            || ! filled($user->domicile)
            || ! filled($user->primary_skill)) {
            throw ValidationException::withMessages([
                'profile' => 'Lengkapi nama, tempat dan tanggal lahir, domisili, serta keahlian di profil sebelum melamar.',
            ]);
        }

        $validated = $request->validate([
            'certificate_id' => ['required', 'integer', 'exists:certificates,id'],
        ]);
        $certificate = Certificate::query()
            ->whereKey($validated['certificate_id'])
            ->where('user_id', $user->id)
            ->when($jobListing->course_id, fn ($query) => $query->where('course_id', $jobListing->course_id))
            ->first();

        if (! $certificate) {
            throw ValidationException::withMessages([
                'certificate_id' => 'Pilih sertifikat milikmu yang sesuai dengan pelatihan lowongan ini.',
            ]);
        }

        $application = JobApplication::firstOrCreate(
            ['user_id' => $user->id, 'job_listing_id' => $jobListing->id],
            [
                'certificate_id' => $certificate->id,
                'applicant_name' => $user->name,
                'applicant_birth_place' => $user->birth_place,
                'applicant_date_of_birth' => $user->date_of_birth,
                'applicant_domicile' => $user->domicile,
                'applicant_primary_skill' => $user->primary_skill,
                'status' => 'sent',
                'status_updated_at' => now(),
            ],
        );

        if (! $application->wasRecentlyCreated) {
            throw ValidationException::withMessages(['job' => 'Kamu sudah mengirim lamaran untuk lowongan ini.']);
        }

        return redirect()->route('profile')->with('success', 'Lamaran berhasil dikirim menggunakan sertifikat '.$certificate->certificate_code.'.');
    }
}
