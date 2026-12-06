<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\JobListing;
use App\Models\NewsArticle;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function landing(): Response
    {
        return Inertia::render('Landing');
    }

    public function jobs(): Response
    {
        $user = request()->user();
        $jobs = JobListing::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('application_deadline')->orWhere('application_deadline', '>=', now()))
            ->where(fn ($query) => $query->whereNull('partner_id')->orWhereHas('partner', fn ($partnerQuery) => $partnerQuery->where('is_active', true)))
            ->with('partner:id,business_name')
            ->when(
                $user?->role === 'jobseeker',
                fn ($query) => $query->withExists([
                    'applications as already_applied' => fn ($applications) => $applications->where('user_id', $user->id),
                ]),
            )
            ->latest()
            ->get();

        return Inertia::render('JobListings', [
            'jobs' => $jobs,
            'certificates' => $user?->role === 'jobseeker'
                ? $user->certificates()->with('course:id,name')->latest('issued_at')->get(['id', 'user_id', 'course_id', 'certificate_code', 'issued_at'])
                : [],
            'profileComplete' => $user?->role === 'jobseeker'
                && filled($user->name)
                && filled($user->birth_place)
                && filled($user->date_of_birth)
                && filled($user->domicile)
                && filled($user->primary_skill),
        ]);
    }

    public function news(): Response
    {
        return Inertia::render('NewsIndex', [
            'news' => NewsArticle::query()
                ->where('scope', 'desa')
                ->where('is_published', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->latest('published_at')
                ->get(['id', 'title', 'slug', 'scope', 'excerpt', 'image_path', 'published_at']),
        ]);
    }

    public function index(): Response
    {
        $user = request()->user();
        $courses = Course::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('partner_id')->orWhereHas('partner', fn ($partnerQuery) => $partnerQuery->where('is_active', true)))
            ->with(['enrollments' => fn ($query) => $query->where('user_id', $user->id)])
            ->withCount('questions')
            ->withCount('materials')
            ->orderBy('id')
            ->get();

        return Inertia::render('Dashboard', [
            'courses' => $courses,
            'jobs' => JobListing::query()
                ->where('is_active', true)
                ->where(fn ($query) => $query->whereNull('application_deadline')->orWhere('application_deadline', '>=', now()))
                ->where(fn ($query) => $query->whereNull('partner_id')->orWhereHas('partner', fn ($partnerQuery) => $partnerQuery->where('is_active', true)))
                ->with(['course:id,name', 'partner:id,business_name'])
                ->latest()
                ->get(),
            'news' => NewsArticle::query()
                ->where('is_published', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->latest('published_at')
                ->take(4)
                ->get(['id', 'title', 'slug', 'scope', 'excerpt', 'source_name', 'source_url', 'image_path', 'published_at']),
            'activeCourseCount' => $user->enrollments()->where('status', 'active')->count(),
            'certificateCount' => $user->certificates()->count(),
        ]);
    }

    public function catalog(): Response
    {
        $user = request()->user();
        $query = Course::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('partner_id')->orWhereHas('partner', fn ($partnerQuery) => $partnerQuery->where('is_active', true)))
            ->with('partner:id,business_name')
            ->withCount(['questions', 'materials'])
            ->orderBy('id');

        if ($user?->role === 'jobseeker') {
            $query->with(['enrollments' => fn ($query) => $query->where('user_id', $user->id)]);
        }

        return Inertia::render('CourseCatalog', ['courses' => $query->get()]);
    }
}
