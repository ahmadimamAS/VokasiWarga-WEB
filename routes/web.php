<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminJobController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LearningController;
use App\Http\Controllers\NewsArticleController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'landing'])->name('home');
Route::post('/register', [AuthController::class, 'register'])->middleware('guest')->name('register');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest')->name('login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/jobs', [DashboardController::class, 'jobs'])->name('jobs.index');
Route::get('/news', [DashboardController::class, 'news'])->name('news.index');
Route::get('/courses', [DashboardController::class, 'catalog'])->name('courses.index');
Route::get('/news/{newsArticle:slug}', [NewsArticleController::class, 'show'])->name('news.show');

Route::middleware(['auth', 'active-account'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');

    Route::middleware('jobseeker')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('/courses/{course:slug}/learn', [LearningController::class, 'show'])->name('courses.learn');
        Route::post('/courses/{course:slug}/attempts', [LearningController::class, 'submit'])->name('courses.attempts.store');
        Route::post('/courses/{course:slug}/materials/{courseMaterial}/complete', [LearningController::class, 'completeMaterial'])->name('courses.materials.complete');
        Route::get('/certificates/{certificate}', [CertificateController::class, 'show'])->name('certificates.show');
        Route::post('/jobs/{jobListing}/applications', [CertificateController::class, 'apply'])->name('jobs.apply');
    });

    Route::middleware('partner')->prefix('partner')->name('partner.')->group(function () {
        Route::get('/', [PartnerController::class, 'index'])->name('index');
        Route::post('/jobs', [PartnerController::class, 'storeJob'])->name('jobs.store');
        Route::put('/jobs/{jobListing}', [PartnerController::class, 'updateJob'])->name('jobs.update');
        Route::patch('/jobs/{jobListing}/availability', [PartnerController::class, 'updateAvailability'])->name('jobs.availability');
        Route::delete('/jobs/{jobListing}', [PartnerController::class, 'destroyJob'])->name('jobs.destroy');
        Route::post('/courses', [CourseManagementController::class, 'store'])->name('courses.store');
        Route::put('/courses/{course}', [CourseManagementController::class, 'update'])->name('courses.update');
        Route::patch('/courses/{course}/availability', [CourseManagementController::class, 'updateAvailability'])->name('courses.availability');
        Route::delete('/courses/{course}', [CourseManagementController::class, 'destroy'])->name('courses.destroy');
        Route::get('/courses/{course}/participants', [CourseManagementController::class, 'participants'])->name('courses.participants');
        Route::post('/courses/{course}/materials', [CourseManagementController::class, 'storeMaterial'])->name('courses.materials.store');
        Route::put('/materials/{courseMaterial}', [CourseManagementController::class, 'updateMaterial'])->name('materials.update');
        Route::delete('/materials/{courseMaterial}', [CourseManagementController::class, 'destroyMaterial'])->name('materials.destroy');
        Route::post('/courses/{course}/questions', [CourseManagementController::class, 'storeQuestion'])->name('courses.questions.store');
        Route::put('/questions/{quizQuestion}', [CourseManagementController::class, 'updateQuestion'])->name('questions.update');
        Route::delete('/questions/{quizQuestion}', [CourseManagementController::class, 'destroyQuestion'])->name('questions.destroy');
        Route::patch('/applications/{jobApplication}', [CourseManagementController::class, 'updateApplication'])->name('applications.update');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/courses', [CourseManagementController::class, 'store'])->name('courses.store');
        Route::put('/courses/{course}', [CourseManagementController::class, 'update'])->name('courses.update');
        Route::patch('/courses/{course}/availability', [CourseManagementController::class, 'updateAvailability'])->name('courses.availability');
        Route::delete('/courses/{course}', [AdminController::class, 'destroyCourse'])->name('courses.destroy');
        Route::get('/courses/{course}/participants', [CourseManagementController::class, 'participants'])->name('courses.participants');
        Route::post('/courses/{course}/questions', [CourseManagementController::class, 'storeQuestion'])->name('courses.questions.store');
        Route::put('/questions/{quizQuestion}', [CourseManagementController::class, 'updateQuestion'])->name('questions.update');
        Route::delete('/questions/{quizQuestion}', [CourseManagementController::class, 'destroyQuestion'])->name('questions.destroy');
        Route::put('/jobs/{jobListing}', [AdminJobController::class, 'update'])->name('jobs.update');
        Route::post('/jobs', [AdminJobController::class, 'store'])->name('jobs.store');
        Route::patch('/jobs/{jobListing}/availability', [AdminJobController::class, 'updateAvailability'])->name('jobs.availability');
        Route::delete('/jobs/{jobListing}', [AdminJobController::class, 'destroy'])->name('jobs.destroy');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::put('/courses/{course}/quiz-settings', [AdminController::class, 'updateQuizSettings'])->name('courses.settings');
        Route::post('/courses/{course}/materials', [AdminController::class, 'storeMaterial'])->name('materials.store');
        Route::put('/materials/{courseMaterial}', [AdminController::class, 'updateMaterial'])->name('materials.update');
        Route::delete('/materials/{courseMaterial}', [AdminController::class, 'destroyMaterial'])->name('materials.destroy');
        Route::post('/news', [NewsArticleController::class, 'store'])->name('news.store');
        Route::put('/news/{newsArticle}', [NewsArticleController::class, 'update'])->name('news.update');
        Route::delete('/news/{newsArticle}', [NewsArticleController::class, 'destroy'])->name('news.destroy');
        Route::patch('/applications/{jobApplication}', [AdminController::class, 'updateApplication'])->name('applications.update');
    });
});
