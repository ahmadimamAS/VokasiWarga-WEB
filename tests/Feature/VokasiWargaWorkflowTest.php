<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Models\LessonCompletion;
use App\Models\NewsArticle;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VokasiWargaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_jobseeker_can_register_and_sign_in_with_a_phone_number(): void
    {
        $this->post(route('register'), [
            'role' => 'jobseeker',
            'name' => 'Ayu Pratama',
            'phone' => '081234567890',
            'email' => '',
            'password' => 'password-kuat',
            'password_confirmation' => 'password-kuat',
            'domicile' => 'Desa Telukagung, Indramayu',
            'primary_skill' => 'Barista',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'phone' => '081234567890',
            'role' => 'jobseeker',
        ]);
        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('login'), [
            'identifier' => '081234567890',
            'password' => 'password-kuat',
            'role' => 'jobseeker',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_failed_quiz_can_be_retried_and_passing_creates_certificate_used_for_job_application(): void
    {
        $user = User::factory()->create([
            'birth_place' => 'Indramayu',
            'date_of_birth' => '1998-04-15',
            'domicile' => 'Desa Telukagung',
            'primary_skill' => 'Barista',
        ]);
        $this->assertTrue($user->is_active);
        $course = $this->createCourse();
        $questions = $this->createQuestions($course);
        $material = $this->createMaterial($course);
        $additionalMaterial = CourseMaterial::create([
            'course_id' => $course->id,
            'title' => 'Materi lanjutan',
            'format' => 'article',
            'body' => 'Materi tambahan yang harus selesai dibaca.',
            'position' => 2,
        ]);
        $job = JobListing::create([
            'course_id' => $course->id,
            'business_name' => 'Kedai Kopi Telukagung',
            'title' => 'Barista pemula',
            'description' => 'Melayani pelanggan.',
            'daily_tasks' => 'Menyeduh kopi dan merapikan alat.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Raya Telukagung',
            'location' => 'Desa Telukagung, Indramayu',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('courses.learn', $course->slug))->assertOk();
        $this->post(route('courses.attempts.store', $course->slug), [
            'answers' => [$questions[0]->id => 'A', $questions[1]->id => 'A'],
        ])->assertSessionHasErrors('answers');
        $this->assertDatabaseCount('quiz_attempts', 0);

        $this->post(route('courses.materials.complete', [$course->slug, $material]))
            ->assertRedirect();

        $this->post(route('courses.attempts.store', $course->slug), [
            'answers' => [$questions[0]->id => 'A', $questions[1]->id => 'A'],
        ])
            ->assertSessionHasErrors('answers');
        $this->assertDatabaseCount('quiz_attempts', 0);

        $this->post(route('courses.materials.complete', [$course->slug, $additionalMaterial]))
            ->assertRedirect();

        $this->post(route('courses.attempts.store', $course->slug), [
            'answers' => [$questions[0]->id => 'A', $questions[1]->id => 'A'],
        ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'score' => 50,
            'passed' => false,
        ]);
        $this->assertDatabaseCount('certificates', 0);

        $this->post(route('courses.attempts.store', $course->slug), [
            'answers' => [$questions[0]->id => 'B', $questions[1]->id => 'A'],
        ])->assertRedirect();

        $certificate = Certificate::where('user_id', $user->id)->where('course_id', $course->id)->firstOrFail();
        $this->assertDatabaseHas('quiz_attempts', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'score' => 100,
            'passed' => true,
        ]);

        $this->post(route('jobs.apply', $job), ['certificate_id' => $certificate->id])
            ->assertRedirect(route('profile'));

        $this->assertDatabaseHas('job_applications', [
            'user_id' => $user->id,
            'job_listing_id' => $job->id,
            'certificate_id' => $certificate->id,
            'status' => 'sent',
            'applicant_name' => $user->name,
            'applicant_birth_place' => 'Indramayu',
            'applicant_domicile' => 'Desa Telukagung',
            'applicant_primary_skill' => 'Barista',
        ]);
        $this->assertSame(
            '1998-04-15',
            JobApplication::where('job_listing_id', $job->id)->firstOrFail()->applicant_date_of_birth->toDateString(),
        );

        $this->post(route('jobs.apply', $job), ['certificate_id' => $certificate->id])
            ->assertSessionHasErrors('job');
    }

    public function test_job_application_requires_complete_applicant_profile_and_profile_can_be_updated(): void
    {
        $user = User::factory()->create(['birth_place' => null, 'date_of_birth' => null]);
        $course = $this->createCourse();
        $job = JobListing::create([
            'course_id' => $course->id,
            'business_name' => 'Kedai Kopi Telukagung',
            'title' => 'Barista pemula',
            'description' => 'Melayani pelanggan.',
            'daily_tasks' => 'Menyeduh kopi.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Raya Telukagung',
            'location' => 'Desa Telukagung, Indramayu',
            'is_active' => true,
        ]);
        $certificate = Certificate::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'certificate_code' => 'VW-PROFILE-2026',
            'issued_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('jobs.apply', $job), ['certificate_id' => $certificate->id])
            ->assertSessionHasErrors('profile');

        $this->put(route('profile.update'), [
            'name' => 'Ayu Pratama',
            'birth_place' => 'Indramayu',
            'date_of_birth' => '1998-04-15',
            'domicile' => 'Desa Telukagung',
            'primary_skill' => 'Barista',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'birth_place' => 'Indramayu',
        ]);
        $this->assertSame('1998-04-15', $user->fresh()->date_of_birth->toDateString());

        $this->post(route('jobs.apply', $job), ['certificate_id' => $certificate->id])
            ->assertRedirect(route('profile'));
    }

    public function test_profile_handles_an_application_certificate_for_a_soft_deleted_course(): void
    {
        $user = User::factory()->create([
            'birth_place' => 'Indramayu',
            'date_of_birth' => '1998-04-15',
            'domicile' => 'Desa Telukagung',
            'primary_skill' => 'Barista',
        ]);
        $course = $this->createCourse();
        $job = JobListing::create([
            'course_id' => $course->id,
            'business_name' => 'Kedai Kopi Telukagung',
            'title' => 'Barista pemula',
            'description' => 'Melayani pelanggan.',
            'daily_tasks' => 'Menyeduh kopi.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Raya Telukagung',
            'location' => 'Desa Telukagung, Indramayu',
            'is_active' => true,
        ]);
        $certificate = Certificate::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'certificate_code' => 'VW-DELETED-COURSE-2026',
            'issued_at' => now(),
        ]);
        $course->delete();

        $this->actingAs($user)
            ->post(route('jobs.apply', $job), ['certificate_id' => $certificate->id])
            ->assertRedirect(route('profile'));

        $this->get(route('profile'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Profile')
                ->where('certificates.0.course', null)
                ->has('applications', 1));
    }

    public function test_only_admin_can_change_course_quiz_settings_and_application_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $course = $this->createCourse();
        $job = JobListing::create([
            'course_id' => $course->id,
            'business_name' => 'Kedai Kopi Telukagung',
            'title' => 'Barista pemula',
            'description' => 'Melayani pelanggan.',
            'daily_tasks' => 'Menyeduh kopi dan merapikan alat.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Raya Telukagung',
            'location' => 'Desa Telukagung, Indramayu',
            'is_active' => true,
        ]);
        $certificate = Certificate::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'certificate_code' => 'VW-TEST-2026',
            'issued_at' => now(),
        ]);
        $application = JobApplication::create([
            'user_id' => $user->id,
            'job_listing_id' => $job->id,
            'certificate_id' => $certificate->id,
            'status' => 'sent',
            'status_updated_at' => now(),
        ]);
        $partner = User::factory()->create(['role' => 'partner']);
        $partnerCreatedJob = $job->replicate();
        $partnerCreatedJob->partner_id = $partner->id;
        $partnerCreatedJob->created_by_role = 'partner';
        $partnerCreatedJob->title = 'Lowongan Mitra';
        $partnerCreatedJob->save();
        $partnerApplication = JobApplication::create([
            'user_id' => $user->id,
            'job_listing_id' => $partnerCreatedJob->id,
            'certificate_id' => $certificate->id,
            'status' => 'sent',
            'status_updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->put(route('admin.courses.settings', $course), ['passing_score' => 85, 'max_attempts' => 4])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.courses.settings', $course), ['passing_score' => 85, 'max_attempts' => 4])
            ->assertRedirect();

        $this->patch(route('admin.applications.update', $application), ['status' => 'interview'])
            ->assertRedirect();
        $this->patch(route('admin.applications.update', $partnerApplication), ['status' => 'accepted'])
            ->assertNotFound();

        $this->assertDatabaseHas('courses', ['id' => $course->id, 'passing_score' => 85, 'max_attempts' => 4]);
        $this->assertDatabaseHas('job_applications', ['id' => $application->id, 'status' => 'interview']);
    }

    public function test_partner_can_create_and_manage_only_their_own_job_listings(): void
    {
        $this->post(route('register'), [
            'role' => 'partner',
            'name' => 'Mitra Usaha',
            'email' => 'mitra@example.test',
            'phone' => '',
            'password' => 'password-kuat',
            'password_confirmation' => 'password-kuat',
            'domicile' => 'Desa Telukagung',
            'business_name' => 'Kedai Mitra',
            'business_address' => 'Jl. Desa',
        ])->assertRedirect(route('partner.index'));

        $partner = User::where('email', 'mitra@example.test')->firstOrFail();
        $this->assertTrue($partner->is_active);
        $this->assertTrue($partner->is_verified);
        $this->post(route('logout'));
        $otherPartner = User::factory()->create(['role' => 'partner']);
        $course = $this->createCourse();

        $this->actingAs($partner)
            ->post(route('partner.jobs.store'), [
                'course_id' => $course->id,
                'title' => 'Asisten barista',
                'description' => 'Membantu pelayanan.',
                'daily_tasks' => 'Melayani dan menyiapkan kopi.',
                'working_hours' => '08.00–14.00',
                'monthly_wage_min' => 1800000,
                'monthly_wage_max' => 2300000,
            ])
            ->assertRedirect();

        $job = JobListing::where('partner_id', $partner->id)->firstOrFail();
        $this->assertSame('Kedai Mitra', $job->business_name);
        $this->assertSame('Jl. Desa', $job->address);

        $otherJob = JobListing::create([
            'partner_id' => $otherPartner->id,
            'created_by_role' => 'partner',
            'course_id' => $course->id,
            'business_name' => 'Usaha Lain',
            'title' => 'Posisi lain',
            'description' => 'Deskripsi.',
            'daily_tasks' => 'Tugas.',
            'working_hours' => '09.00–17.00',
            'monthly_wage_min' => 1000000,
            'monthly_wage_max' => 1500000,
            'address' => 'Jalan lain',
            'location' => 'Telukagung',
            'is_active' => true,
        ]);

        $this->patch(route('partner.jobs.availability', $otherJob), ['is_active' => false])
            ->assertNotFound();
        $this->patch(route('partner.jobs.availability', $job), ['is_active' => false])
            ->assertRedirect();

        $this->assertDatabaseHas('job_listings', ['id' => $job->id, 'is_active' => false]);
        $this->assertDatabaseHas('job_listings', ['id' => $otherJob->id, 'is_active' => true]);
    }

    public function test_admin_can_publish_news_and_only_published_news_is_available_to_jobseekers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $jobseeker = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Kegiatan Desa',
            'scope' => 'desa',
            'excerpt' => 'Informasi kegiatan desa.',
            'body' => 'Isi berita.',
            'source_name' => 'Pemerintah Desa',
            'source_url' => 'https://example.test/berita',
            'is_published' => true,
        ])->assertRedirect();

        $article = NewsArticle::firstOrFail();
        $this->actingAs($jobseeker)->get(route('news.show', $article->slug))->assertOk();

        $article->update(['is_published' => false, 'published_at' => null]);
        $this->get(route('news.show', $article->slug))->assertNotFound();
        $this->actingAs($admin)->get(route('news.show', $article->slug))->assertOk();
    }

    public function test_admin_can_upload_replace_and_delete_news_images_without_losing_existing_images_on_edit(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.news.store'), $this->newsPayload([
            'image' => $this->fakeNewsPng(),
        ]))->assertRedirect();

        $article = NewsArticle::query()->firstOrFail();
        $originalImagePath = $article->image_path;
        $this->assertNotNull($originalImagePath);
        Storage::disk('public')->assertExists($originalImagePath);

        $this->get(route('news.index'))
            ->assertInertia(fn ($page) => $page
                ->component('NewsIndex')
                ->where('news.0.image_url', '/storage/'.$originalImagePath));
        $this->get(route('news.show', $article->slug))
            ->assertInertia(fn ($page) => $page
                ->component('NewsDetail')
                ->where('article.image_url', '/storage/'.$originalImagePath));
        $jobseeker = User::factory()->create();
        $this->actingAs($jobseeker)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('news.0.image_url', '/storage/'.$originalImagePath));

        $this->actingAs($admin);
        $this->post(route('admin.news.update', $article), $this->newsPayload([
            '_method' => 'PUT',
            'title' => 'Berita diperbarui tanpa gambar baru',
        ]))->assertRedirect();
        $this->assertSame($originalImagePath, $article->fresh()->image_path);
        Storage::disk('public')->assertExists($originalImagePath);

        $this->post(route('admin.news.update', $article), $this->newsPayload([
            '_method' => 'PUT',
            'title' => 'Berita dengan gambar pengganti',
            'image' => $this->fakeNewsPng('replacement.png'),
        ]))->assertRedirect();

        $replacementImagePath = $article->fresh()->image_path;
        $this->assertNotSame($originalImagePath, $replacementImagePath);
        Storage::disk('public')->assertMissing($originalImagePath);
        Storage::disk('public')->assertExists($replacementImagePath);

        $this->delete(route('admin.news.destroy', $article))->assertRedirect();
        Storage::disk('public')->assertMissing($replacementImagePath);
    }

    public function test_admin_news_image_upload_rejects_unsupported_formats_and_files_over_two_megabytes(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $unsupportedFormatResponse = $this->actingAs($admin)->post(route('admin.news.store'), $this->newsPayload([
            'image' => UploadedFile::fake()->createWithContent('unsupported.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
        ]));
        $unsupportedFormatResponse->assertSessionHasErrors('image');
        $this->assertStringContainsString('jpg, jpeg, png, webp', session('errors')->getBag('default')->first('image'));

        $largePng = str_pad($this->newsPngContents(), (2 * 1024 * 1024) + 1, 'x');
        $oversizedImageResponse = $this->post(route('admin.news.store'), $this->newsPayload([
            'image' => UploadedFile::fake()->createWithContent('too-large.png', $largePng),
        ]));
        $oversizedImageResponse->assertSessionHasErrors('image');
        $this->assertStringContainsString('2048', session('errors')->getBag('default')->first('image'));

        $this->assertDatabaseCount('news_articles', 0);
    }

    public function test_public_homepage_keeps_news_on_its_dedicated_page(): void
    {
        $published = NewsArticle::create([
            'title' => 'Berita Publik Desa',
            'slug' => 'berita-publik-desa',
            'scope' => 'desa',
            'excerpt' => 'Kabar terbaru untuk warga.',
            'body' => 'Isi berita publik.',
            'source_name' => 'Pemerintah Desa',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);
        NewsArticle::create([
            'title' => 'Berita Draft Internal',
            'slug' => 'berita-draft-internal',
            'scope' => 'desa',
            'excerpt' => 'Draf yang belum diterbitkan.',
            'body' => 'Isi draf.',
            'source_name' => 'Pemerintah Desa',
            'is_published' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Landing')
            ->assertDontSee($published->title)
            ->assertDontSee('Berita Draft Internal');
        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Berita Draft Internal');
        $this->get(route('news.show', $published->slug))->assertOk();
    }

    public function test_public_job_and_news_pages_show_only_their_relevant_active_content(): void
    {
        $course = $this->createCourse();
        $activeJob = JobListing::create([
            'course_id' => $course->id,
            'business_name' => 'Kedai Aktif',
            'title' => 'Lowongan Aktif',
            'description' => 'Deskripsi.',
            'daily_tasks' => 'Tugas.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Desa',
            'location' => 'Desa Telukagung',
            'is_active' => true,
        ]);
        JobListing::create([
            'course_id' => $course->id,
            'business_name' => 'Kedai Nonaktif',
            'title' => 'Lowongan Nonaktif',
            'description' => 'Deskripsi.',
            'daily_tasks' => 'Tugas.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Desa',
            'location' => 'Desa Telukagung',
            'is_active' => false,
        ]);

        NewsArticle::create([
            'title' => 'Kabar Desa Terbit',
            'slug' => 'kabar-desa-terbit',
            'scope' => 'desa',
            'excerpt' => 'Kabar terbaru.',
            'body' => 'Isi berita.',
            'source_name' => 'Pemerintah Desa',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);
        NewsArticle::create([
            'title' => 'Kabar Wilayah Luar',
            'slug' => 'kabar-wilayah-luar',
            'scope' => 'luar',
            'excerpt' => 'Berita sekitar.',
            'body' => 'Isi berita.',
            'source_name' => 'Sumber Berita',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);
        NewsArticle::create([
            'title' => 'Kabar Desa Mendatang',
            'slug' => 'kabar-desa-mendatang',
            'scope' => 'desa',
            'excerpt' => 'Berita yang belum tayang.',
            'body' => 'Isi berita.',
            'source_name' => 'Pemerintah Desa',
            'is_published' => true,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('JobListings')
            ->assertSee($activeJob->title)
            ->assertDontSee('Lowongan Nonaktif');
        $this->get(route('news.index'))
            ->assertOk()
            ->assertSee('NewsIndex')
            ->assertSee('Kabar Desa Terbit')
            ->assertDontSee('Kabar Wilayah Luar')
            ->assertDontSee('Kabar Desa Mendatang');
    }

    public function test_admin_cannot_be_registered_through_the_public_form(): void
    {
        $this->post(route('register'), [
            'role' => 'admin',
            'name' => 'Admin Palsu',
            'email' => 'fake-admin@example.test',
            'password' => 'password-kuat',
            'password_confirmation' => 'password-kuat',
            'domicile' => 'Desa Telukagung',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'fake-admin@example.test']);
    }

    public function test_course_catalog_has_a_dedicated_page(): void
    {
        $user = User::factory()->create();
        $course = $this->createCourse();

        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee('CourseCatalog')
            ->assertSee($course->name)
            ->assertDontSee('Lowongan Kerja UMKM');

        $this->get(route('courses.learn', $course->slug))->assertRedirect();

        $this->actingAs($user)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('CourseCatalog')
            ->assertDontSee('Lowongan Kerja UMKM');
    }

    public function test_jobseeker_dashboard_lists_every_active_job_listing(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 4) as $number) {
            JobListing::create([
                'business_name' => 'UMKM '.$number,
                'title' => 'Posisi '.$number,
                'description' => 'Deskripsi lowongan.',
                'daily_tasks' => 'Tugas.',
                'working_hours' => '08.00–16.00',
                'monthly_wage_min' => 1000000,
                'monthly_wage_max' => 1500000,
                'address' => 'Alamat',
                'location' => 'Indramayu',
                'is_active' => true,
            ]);
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard')
                ->has('jobs', 4));
    }

    public function test_partner_owned_course_requires_learning_content_before_publication(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);
        $otherPartner = User::factory()->create(['role' => 'partner']);
        $courseData = [
            'name' => 'Pelatihan Roti Rumahan',
            'category' => 'kuliner',
            'icon' => '🧵',
            'description' => 'Dasar membuat roti untuk UMKM.',
            'lesson_title' => 'Persiapan adonan',
            'practice_points' => ['Timbang bahan', 'Uleni adonan'],
            'duration_minutes' => 60,
            'level' => 'Pemula',
            'passing_score' => 80,
            'max_attempts' => 3,
        ];

        $this->actingAs($partner)
            ->post(route('partner.courses.store'), $courseData)
            ->assertRedirect();

        $course = Course::where('name', 'Pelatihan Roti Rumahan')->firstOrFail();
        $this->assertSame($partner->id, $course->partner_id);
        $this->assertSame('🧵', $course->icon);
        $this->assertFalse($course->is_active);

        $this->actingAs($otherPartner)
            ->put(route('partner.courses.update', $course), ['icon' => '✂'])
            ->assertNotFound();

        $this->actingAs($partner)
            ->put(route('partner.courses.update', $course), ['icon' => '🍞'])
            ->assertRedirect();
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'icon' => '🍞']);

        $this->patch(route('partner.courses.availability', $course), ['is_active' => true])
            ->assertRedirect();

        $this->post(route('partner.courses.materials.store', $course), [
            'title' => 'Materi adonan',
            'format' => 'article',
            'body' => 'Langkah menyiapkan bahan.',
        ])->assertRedirect();
        $this->post(route('partner.courses.materials.store', $course), [
            'title' => 'Materi pengovenan',
            'format' => 'article',
            'body' => 'Cara mengatur suhu oven.',
        ])->assertRedirect();
        $this->post(route('partner.courses.questions.store', $course), [
            'question' => 'Apa langkah pertama?',
            'options' => ['A' => 'Menimbang bahan', 'B' => 'Menyajikan roti'],
            'correct_option' => 'A',
        ])->assertRedirect();

        $this->patch(route('partner.courses.availability', $course), ['is_active' => true])
            ->assertRedirect();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'partner_id' => $partner->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('course_materials', 2);
        $this->get(route('courses.index'))->assertSee('Pelatihan Roti Rumahan');

        $participant = User::factory()->create();
        $participant->enrollments()->create(['course_id' => $course->id, 'status' => 'active']);
        LessonCompletion::create([
            'user_id' => $participant->id,
            'course_material_id' => $course->materials()->firstOrFail()->id,
            'completed_at' => now(),
        ]);
        $this->actingAs($partner)
            ->getJson(route('partner.courses.participants', $course))
            ->assertOk()
            ->assertJsonPath('participants.0.progress_percent', 50);
        LessonCompletion::create([
            'user_id' => $participant->id,
            'course_material_id' => $course->materials()->where('position', 2)->firstOrFail()->id,
            'completed_at' => now(),
        ]);
        $this->getJson(route('partner.courses.participants', $course))
            ->assertOk()
            ->assertJsonPath('participants.0.progress_percent', 100);
        $this->actingAs($otherPartner)
            ->getJson(route('partner.courses.participants', $course))
            ->assertNotFound();
    }

    public function test_partner_can_review_only_applications_for_their_own_jobs(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);
        $otherPartner = User::factory()->create(['role' => 'partner']);
        $jobseeker = User::factory()->create();
        $course = $this->createCourse();
        $certificate = Certificate::create([
            'user_id' => $jobseeker->id,
            'course_id' => $course->id,
            'certificate_code' => 'VW-REVIEW-2026',
            'issued_at' => now(),
        ]);
        $job = JobListing::create([
            'partner_id' => $partner->id,
            'created_by_role' => 'partner',
            'course_id' => $course->id,
            'business_name' => 'Kedai Mitra',
            'title' => 'Barista',
            'description' => 'Melayani pelanggan.',
            'daily_tasks' => 'Menyeduh kopi.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Desa',
            'location' => 'Telukagung',
            'is_active' => true,
        ]);
        $otherJob = JobListing::create([
            'partner_id' => $otherPartner->id,
            'created_by_role' => 'partner',
            'course_id' => $course->id,
            'business_name' => 'Usaha Lain',
            'title' => 'Asisten',
            'description' => 'Membantu usaha.',
            'daily_tasks' => 'Membantu.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1800000,
            'monthly_wage_max' => 2300000,
            'address' => 'Jl. Lain',
            'location' => 'Telukagung',
            'is_active' => true,
        ]);
        $application = JobApplication::create([
            'user_id' => $jobseeker->id,
            'job_listing_id' => $job->id,
            'certificate_id' => $certificate->id,
            'status' => 'sent',
            'status_updated_at' => now(),
        ]);
        $adminCreatedJob = $job->replicate();
        $adminCreatedJob->created_by_role = 'admin';
        $adminCreatedJob->title = 'Lowongan yang dibuat admin';
        $adminCreatedJob->save();
        $adminCreatedApplication = JobApplication::create([
            'user_id' => $jobseeker->id,
            'job_listing_id' => $adminCreatedJob->id,
            'certificate_id' => $certificate->id,
            'status' => 'sent',
            'status_updated_at' => now(),
        ]);
        $otherApplication = JobApplication::create([
            'user_id' => $jobseeker->id,
            'job_listing_id' => $otherJob->id,
            'certificate_id' => $certificate->id,
            'status' => 'sent',
            'status_updated_at' => now(),
        ]);

        $this->actingAs($partner)
            ->patch(route('partner.applications.update', $application), ['status' => 'processing'])
            ->assertRedirect();
        $this->assertDatabaseHas('job_applications', ['id' => $application->id, 'status' => 'processing']);

        $this->patch(route('partner.applications.update', $application), ['status' => 'accepted'])
            ->assertRedirect();
        $this->patch(route('partner.applications.update', $otherApplication), ['status' => 'rejected'])
            ->assertNotFound();
        $this->patch(route('partner.applications.update', $adminCreatedApplication), ['status' => 'rejected'])
            ->assertNotFound();

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('job_applications', [
            'id' => $otherApplication->id,
            'status' => 'sent',
        ]);
    }

    public function test_admin_can_disable_and_reactivate_partner_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $partner = User::factory()->create(['role' => 'partner', 'is_active' => true, 'is_verified' => true]);

        $this->actingAs($admin)->patch(route('admin.users.deactivate', $partner))
            ->assertSessionHasErrors('reason');
        $this->patch(route('admin.users.deactivate', $partner), [
            'reason' => 'Dokumen verifikasi usaha belum lengkap.',
        ])
            ->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $partner->id,
            'is_active' => false,
            'deactivation_reason' => 'Dokumen verifikasi usaha belum lengkap.',
        ]);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'identifier' => $partner->email,
            'password' => 'password',
            'role' => 'partner',
        ])->assertSessionHasErrors('identifier');
        $this->actingAs($partner->refresh())->get(route('profile'))->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.users.activate', $partner))->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $partner->id,
            'is_active' => true,
            'deactivation_reason' => null,
        ]);

        $this->post(route('admin.users.store'), [
            'name' => 'Pencari Kerja Baru',
            'role' => 'jobseeker',
            'email' => 'pencari@example.test',
            'password' => 'password-kuat',
            'password_confirmation' => 'password-kuat',
            'domicile' => 'Desa Telukagung',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'email' => 'pencari@example.test',
            'role' => 'jobseeker',
            'is_active' => true,
        ]);
        $this->get(route('admin.index'))->assertOk()->assertSee('Admin');

    }

    public function test_partner_can_publish_new_course_directly_to_catalog(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);

        $this->actingAs($partner)->post(route('partner.courses.store'), [
            'name' => 'Pemasaran Media Sosial',
            'category' => 'digital',
            'description' => 'Belajar memasarkan UMKM melalui media sosial.',
            'lesson_title' => 'Konten promosi',
            'practice_points' => ['Membuat kalender konten'],
            'duration_minutes' => 90,
            'level' => 'Pemula',
            'passing_score' => 80,
            'max_attempts' => 3,
            'is_active' => true,
        ])->assertRedirect();

        $course = Course::where('name', 'Pemasaran Media Sosial')->firstOrFail();
        $this->assertTrue($course->is_active);
        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Pemasaran Media Sosial');
    }

    public function test_admin_can_create_courses_and_umkm_jobs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.courses.store'), [
            'name' => 'Administrasi UMKM',
            'category' => 'Bisnis',
            'icon' => 'star',
            'description' => 'Kelas administrasi usaha kecil.',
            'lesson_title' => 'Pencatatan keuangan',
            'practice_points' => ['Menyusun catatan transaksi'],
            'duration_minutes' => 90,
            'level' => 'Pemula',
            'passing_score' => 80,
            'max_attempts' => 3,
            'is_active' => true,
        ])->assertRedirect();

        $course = Course::query()->where('name', 'Administrasi UMKM')->firstOrFail();
        $this->assertSame('admin', $course->created_by_role);
        $this->assertTrue($course->is_active);

        $this->post(route('admin.courses.questions.store', $course), [
            'question' => 'Apa yang dicatat setiap hari?',
            'options' => ['A' => 'Transaksi usaha', 'B' => 'Warna kemasan'],
            'correct_option' => 'A',
        ])->assertRedirect();

        $this->assertDatabaseHas('quiz_questions', [
            'course_id' => $course->id,
            'question' => 'Apa yang dicatat setiap hari?',
            'correct_option' => 'A',
        ]);

        $this->post(route('admin.jobs.store'), [
            'course_id' => $course->id,
            'title' => 'Staf Administrasi',
            'description' => 'Membantu pencatatan kegiatan usaha.',
            'daily_tasks' => 'Mencatat transaksi harian.',
            'working_hours' => '08.00–16.00',
            'monthly_wage_min' => 1500000,
            'monthly_wage_max' => 2000000,
            'business_name' => 'UMKM Telukagung',
            'address' => 'Jl. Raya Telukagung',
            'location' => 'Indramayu',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('job_listings', [
            'course_id' => $course->id,
            'title' => 'Staf Administrasi',
            'business_name' => 'UMKM Telukagung',
            'created_by_role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_admin_course_slug_avoids_slugs_used_by_soft_deleted_courses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $deletedCourse = $this->createCourse();
        $deletedCourse->update(['slug' => 'a']);
        $deletedCourse->delete();

        $this->actingAs($admin)->post(route('admin.courses.store'), [
            'name' => 'a',
            'category' => 'Bisnis',
            'icon' => 'star',
            'description' => 'Kelas pengujian.',
            'lesson_title' => 'Materi pertama',
            'practice_points' => ['Poin praktik'],
            'duration_minutes' => 60,
            'level' => 'Pemula',
            'passing_score' => 80,
            'max_attempts' => 3,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('courses', [
            'name' => 'a',
            'slug' => 'a-1',
            'deleted_at' => null,
        ]);
    }

    public function test_admin_can_only_manage_courses_and_jobs_created_by_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $partner = User::factory()->create(['role' => 'partner']);
        $partnerCourse = $this->createCourse();
        $partnerCourse->update([
            'slug' => 'partner-owned-course',
            'partner_id' => $partner->id,
            'created_by_role' => 'partner',
        ]);
        $adminCourse = $this->createCourse();
        $adminCourse->update(['slug' => 'admin-owned-course', 'created_by_role' => 'admin']);

        $partnerJob = JobListing::create([
            'partner_id' => $partner->id,
            'created_by_role' => 'partner',
            'course_id' => $partnerCourse->id,
            'business_name' => 'Mitra',
            'title' => 'Lowongan Mitra',
            'description' => 'Deskripsi.',
            'daily_tasks' => 'Tugas.',
            'working_hours' => '08.00-16.00',
            'monthly_wage_min' => 1000000,
            'monthly_wage_max' => 1500000,
            'address' => 'Alamat',
            'location' => 'Indramayu',
            'is_active' => true,
        ]);
        $adminJob = JobListing::create([
            'created_by_role' => 'admin',
            'course_id' => $adminCourse->id,
            'business_name' => 'VokasiWarga',
            'title' => 'Lowongan Admin',
            'description' => 'Deskripsi.',
            'daily_tasks' => 'Tugas.',
            'working_hours' => '08.00-16.00',
            'monthly_wage_min' => 1000000,
            'monthly_wage_max' => 1500000,
            'address' => 'Alamat',
            'location' => 'Indramayu',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.courses.update', $partnerCourse), ['name' => 'Diubah admin'])
            ->assertNotFound();
        $this->put(route('admin.courses.settings', $partnerCourse), [
            'passing_score' => 90,
            'max_attempts' => 3,
        ])->assertNotFound();
        $this->patch(route('admin.courses.availability', $partnerCourse), ['is_active' => false])->assertNotFound();
        $this->delete(route('admin.courses.destroy', $partnerCourse))->assertNotFound();
        $this->put(route('admin.jobs.update', $partnerJob), [])->assertNotFound();
        $this->patch(route('admin.jobs.availability', $partnerJob), ['is_active' => false])->assertNotFound();
        $this->delete(route('admin.jobs.destroy', $partnerJob))->assertNotFound();

        $this->put(route('admin.courses.settings', $adminCourse), [
            'passing_score' => 90,
            'max_attempts' => 3,
        ])->assertRedirect();
        $this->patch(route('admin.jobs.availability', $adminJob), ['is_active' => false])
            ->assertRedirect();

        $question = $partnerCourse->questions()->create([
            'question' => 'Pertanyaan mitra?',
            'options' => ['A' => 'Benar', 'B' => 'Salah'],
            'correct_option' => 'A',
            'position' => 1,
        ]);
        $this->post(route('admin.courses.questions.store', $partnerCourse), [
            'question' => 'Admin menyisipkan?',
            'options' => ['A' => 'Ya', 'B' => 'Tidak'],
            'correct_option' => 'A',
        ])->assertNotFound();
        $this->delete(route('admin.questions.destroy', $question))->assertNotFound();
    }

    public function test_partner_can_visit_public_pages_and_dashboard_handles_jobs_with_deleted_courses(): void
    {
        $partner = User::factory()->create(['role' => 'partner']);
        $course = $this->createCourse();
        $job = JobListing::create([
            'partner_id' => $partner->id,
            'created_by_role' => 'partner',
            'course_id' => $course->id,
            'business_name' => 'Mitra Telukagung',
            'title' => 'Pekerjaan tanpa kelas aktif',
            'description' => 'Deskripsi.',
            'daily_tasks' => 'Tugas.',
            'working_hours' => '08.00-16.00',
            'monthly_wage_min' => 1000000,
            'monthly_wage_max' => 1500000,
            'address' => 'Alamat',
            'location' => 'Indramayu',
            'is_active' => true,
        ]);
        $course->delete();

        $this->actingAs($partner)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertSee('PartnerDashboard')
            ->assertSee($job->title);
        $this->get(route('courses.index'))->assertOk()->assertSee('CourseCatalog');
        $this->get(route('jobs.index'))->assertOk()->assertSee('JobListings');
        $this->get(route('news.index'))->assertOk()->assertSee('NewsIndex');
    }

    public function test_dynamic_job_fields_deadline_and_owned_deletion_are_enforced(): void
    {
        $owner = User::factory()->create(['role' => 'partner']);
        $other = User::factory()->create(['role' => 'partner']);
        $jobseeker = User::factory()->create();
        $course = $this->createCourse();
        $ownerJob = JobListing::create([
            'partner_id' => $owner->id,
            'created_by_role' => 'partner',
            'course_id' => $course->id,
            'business_name' => 'UMKM Pemilik',
            'title' => 'Produksi Kreatif',
            'description' => 'Mengolah pesanan.',
            'requirements' => 'Teliti dan mau belajar.',
            'employment_type' => 'Paruh Waktu',
            'vacancies' => 3,
            'application_deadline' => now()->addWeek(),
            'daily_tasks' => 'Memproduksi.',
            'working_hours' => '08.00–12.00',
            'monthly_wage_min' => 1000000,
            'monthly_wage_max' => 1500000,
            'address' => 'Jl. Desa',
            'location' => 'Telukagung',
            'is_active' => true,
        ]);
        $otherJob = JobListing::create([
            'partner_id' => $other->id,
            'created_by_role' => 'partner',
            'course_id' => $course->id,
            'business_name' => 'UMKM Lain',
            'title' => 'Posisi Lain',
            'description' => 'Deskripsi.',
            'daily_tasks' => 'Tugas.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1000000,
            'monthly_wage_max' => 1500000,
            'address' => 'Jl. Lain',
            'location' => 'Telukagung',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->delete(route('partner.jobs.destroy', $ownerJob))
            ->assertRedirect();
        $this->assertSoftDeleted('job_listings', ['id' => $ownerJob->id]);

        $this->actingAs($owner)
            ->delete(route('partner.jobs.destroy', $otherJob))
            ->assertNotFound();
        $this->assertDatabaseHas('job_listings', ['id' => $otherJob->id, 'vacancies' => 1]);

        $certificate = Certificate::create([
            'user_id' => $jobseeker->id,
            'course_id' => $course->id,
            'certificate_code' => 'VW-DEADLINE-2026',
            'issued_at' => now(),
        ]);
        $expiredJob = JobListing::create([
            'partner_id' => $owner->id,
            'created_by_role' => 'partner',
            'course_id' => $course->id,
            'business_name' => 'UMKM Pemilik',
            'title' => 'Posisi Berakhir',
            'description' => 'Deskripsi.',
            'application_deadline' => now()->subDay(),
            'daily_tasks' => 'Tugas.',
            'working_hours' => '08.00–14.00',
            'monthly_wage_min' => 1000000,
            'monthly_wage_max' => 1500000,
            'address' => 'Jl. Desa',
            'location' => 'Telukagung',
            'is_active' => true,
        ]);

        $this->actingAs($jobseeker)
            ->post(route('jobs.apply', $expiredJob), ['certificate_id' => $certificate->id])
            ->assertStatus(422);
    }

    private function newsPayload(array $overrides = []): array
    {
        return [
            'title' => 'Berita pengujian gambar',
            'scope' => 'desa',
            'excerpt' => 'Ringkasan berita pengujian.',
            'body' => 'Isi berita untuk menguji gambar.',
            'source_name' => 'Pemerintah Desa',
            'source_url' => '',
            'is_published' => true,
            ...$overrides,
        ];
    }

    private function fakeNewsPng(string $name = 'news.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $this->newsPngContents());
    }

    private function newsPngContents(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
    }

    private function createCourse(): Course
    {
        return Course::create([
            'name' => 'Barista Dasar UMKM',
            'slug' => 'barista-test',
            'category' => 'barista',
            'description' => 'Belajar teknik dasar menyeduh kopi.',
            'lesson_title' => 'Teknik menyeduh kopi',
            'practice_points' => ['Timbang kopi', 'Atur suhu air'],
            'duration_minutes' => 45,
            'level' => 'Pemula',
            'passing_score' => 80,
            'max_attempts' => 2,
            'is_active' => true,
        ]);
    }

    private function createMaterial(Course $course): CourseMaterial
    {
        return CourseMaterial::create([
            'course_id' => $course->id,
            'title' => 'Materi dasar',
            'format' => 'article',
            'body' => 'Pelajari materi sebelum kuis.',
            'source_name' => 'Materi kelas',
            'position' => 1,
        ]);
    }

    private function createQuestions(Course $course): array
    {
        return [
            QuizQuestion::create([
                'course_id' => $course->id,
                'question' => 'Berapakah 15 x 15?',
                'options' => ['A' => '150', 'B' => '225'],
                'correct_option' => 'B',
                'position' => 1,
            ]),
            QuizQuestion::create([
                'course_id' => $course->id,
                'question' => 'Bagaimana membersihkan alat?',
                'options' => ['A' => 'Cuci dan keringkan', 'B' => 'Simpan saat basah'],
                'correct_option' => 'A',
                'position' => 2,
            ]),
        ];
    }
}
