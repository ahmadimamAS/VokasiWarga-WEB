<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\JobListing;
use App\Models\QuizQuestion;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $materials = [
            'barista-dasar-umkm' => [
                'title' => 'Persiapan dan rasio seduh kopi',
                'format' => 'article',
                'body' => "Mulai dengan membersihkan alat seduh dan menyiapkan biji kopi yang segar. Timbang kopi dan air agar rasa dapat dibuat konsisten.\n\nUntuk latihan awal, gunakan rasio 1:15. Contohnya, 15 gram kopi menggunakan sekitar 225 gram air. Tuang air perlahan dan merata, lalu catat hasil seduhan untuk evaluasi.\n\nSetelah praktik, cuci dan keringkan seluruh alat sebelum disimpan.",
                'source_name' => 'Materi demonstrasi VokasiWarga',
            ],
            'menjahit-dan-permak' => [
                'title' => 'Mengukur bahan dan membuat jahitan dasar',
                'format' => 'article',
                'body' => "Periksa kondisi pakaian dan pastikan ukuran yang dibutuhkan bersama pelanggan. Tandai garis potong sebelum menggunakan gunting agar bahan tidak terbuang.\n\nAtur tegangan benang sesuai kain, lakukan uji jahit pada potongan kecil, lalu jahit dengan kecepatan stabil. Pastikan jarum dan area kerja aman.\n\nAkhiri dengan merapikan benang dan memeriksa kekuatan serta kerapian jahitan.",
                'source_name' => 'Materi demonstrasi VokasiWarga',
            ],
            'servis-elektronik-hp' => [
                'title' => 'Pemeriksaan awal dan keselamatan kerja',
                'format' => 'article',
                'body' => "Tanyakan gejala kerusakan kepada pemilik perangkat dan catat kondisinya. Sebelum pemeriksaan, matikan perangkat dan lepaskan sambungan listrik atau pengisi daya.\n\nGunakan alat yang sesuai dan jaga meja kerja tetap rapi. Jangan meminta kata sandi pribadi atau membuka data tanpa izin pelanggan.\n\nSampaikan hasil pemeriksaan awal dan langkah lanjutan dengan bahasa yang mudah dipahami.",
                'source_name' => 'Materi demonstrasi VokasiWarga',
            ],
            'admin-toko-online' => [
                'title' => 'Mengelola katalog dan pesanan toko',
                'format' => 'article',
                'body' => "Pastikan nama produk, harga, stok, dan keterangan mudah dipahami. Gunakan foto yang sesuai dengan produk dan perbarui informasi bila ada perubahan.\n\nCatat setiap pesanan, alamat pengiriman, serta status pemrosesannya. Jaga data pelanggan dan jangan pernah meminta kata sandi akun mereka.\n\nBalas pertanyaan dengan sopan, akurat, dan tepat waktu. Periksa kembali pesanan sebelum diteruskan ke proses pengiriman.",
                'source_name' => 'Materi demonstrasi VokasiWarga',
            ],
        ];

        $courses = [
            [
                'slug' => 'barista-dasar-umkm',
                'name' => 'Barista Dasar UMKM',
                'category' => 'barista',
                'description' => 'Pelajari teknik menyeduh kopi dasar untuk bekerja di kedai lokal.',
                'lesson_title' => 'Teknik Dasar Menyeduh Kopi UMKM',
                'practice_points' => ['Timbang kopi dan air dengan rasio yang tepat.', 'Atur suhu dan tuang air secara merata.', 'Cuci dan keringkan alat setelah digunakan.'],
                'duration_minutes' => 45,
                'level' => 'Pemula',
                'questions' => [
                    ['question' => 'Jika memakai 15 g kopi dengan rasio 1:15, berapa berat air yang digunakan?', 'options' => ['A' => '150 g', 'B' => '225 g', 'C' => '300 g'], 'correct_option' => 'B'],
                    ['question' => 'Apa yang dilakukan pada alat seduh setelah digunakan?', 'options' => ['A' => 'Dicuci dan dikeringkan', 'B' => 'Dibiarkan sampai dipakai lagi', 'C' => 'Disimpan saat masih basah'], 'correct_option' => 'A'],
                ],
                'job' => ['business_name' => 'Kedai Kopi Telukagung', 'title' => 'Barista pemula', 'description' => 'Membantu operasional kedai kopi dan melayani pelanggan.', 'daily_tasks' => 'Menyiapkan area kerja, menimbang dan menyeduh kopi, melayani pesanan, serta membersihkan alat.', 'working_hours' => 'Senin–Sabtu · 08.00–14.00', 'monthly_wage_min' => 1800000, 'monthly_wage_max' => 2300000, 'address' => 'Jl. Raya Telukagung No. 12', 'location' => 'Desa Telukagung, Indramayu'],
            ],
            [
                'slug' => 'menjahit-dan-permak',
                'name' => 'Menjahit & Permak',
                'category' => 'menjahit',
                'description' => 'Kuasai dasar pengukuran, jahitan, dan perbaikan pakaian.',
                'lesson_title' => 'Dasar Mengukur dan Menjahit',
                'practice_points' => ['Ukur pakaian dan tandai bahan sebelum dipotong.', 'Atur tegangan benang sesuai jenis kain.', 'Jaga posisi tangan dan kain saat menjahit.'],
                'duration_minutes' => 60,
                'level' => 'Pemula',
                'questions' => [
                    ['question' => 'Apa langkah awal sebelum memotong kain?', 'options' => ['A' => 'Mengukur dan memberi tanda', 'B' => 'Langsung menjahit', 'C' => 'Mencuci mesin jahit'], 'correct_option' => 'A'],
                    ['question' => 'Bagaimana menjaga hasil jahitan tetap rapi?', 'options' => ['A' => 'Menarik kain sekuatnya', 'B' => 'Mengatur tegangan benang dan menjahit stabil', 'C' => 'Melepas sepatu mesin'], 'correct_option' => 'B'],
                ],
                'job' => ['business_name' => 'Rumah Jahit Telukagung', 'title' => 'Asisten jahit', 'description' => 'Membantu menerima pesanan dan proses permak pakaian.', 'daily_tasks' => 'Mengukur pakaian, menyiapkan bahan, membantu proses jahit dan merapikan hasil.', 'working_hours' => 'Senin–Sabtu · 09.00–16.00', 'monthly_wage_min' => 1600000, 'monthly_wage_max' => 2100000, 'address' => 'Jl. Desa Telukagung No. 8', 'location' => 'Desa Telukagung, Indramayu'],
            ],
            [
                'slug' => 'servis-elektronik-hp',
                'name' => 'Servis Elektronik/HP',
                'category' => 'servis',
                'description' => 'Kenali pemeriksaan awal dan perawatan perangkat elektronik ringan.',
                'lesson_title' => 'Pemeriksaan Awal Perangkat',
                'practice_points' => ['Pastikan perangkat tidak terhubung ke sumber listrik.', 'Tanyakan dan catat keluhan pelanggan.', 'Siapkan alat kerja sesuai pemeriksaan.'],
                'duration_minutes' => 75,
                'level' => 'Pemula',
                'questions' => [
                    ['question' => 'Apa yang harus dilakukan sebelum memeriksa perangkat elektronik?', 'options' => ['A' => 'Memastikan perangkat tidak tersambung listrik', 'B' => 'Menyiram perangkat dengan air', 'C' => 'Membuka perangkat sambil mengisi daya'], 'correct_option' => 'A'],
                    ['question' => 'Bagaimana mencatat keluhan pelanggan?', 'options' => ['A' => 'Mencatat gejala yang disampaikan dengan jelas', 'B' => 'Menebak tanpa bertanya', 'C' => 'Menghapus data pelanggan'], 'correct_option' => 'A'],
                ],
                'job' => ['business_name' => 'Bengkel Gawai Telukagung', 'title' => 'Asisten servis gawai', 'description' => 'Membantu pemeriksaan awal dan pelayanan pelanggan.', 'daily_tasks' => 'Mencatat keluhan, membantu pemeriksaan awal, merapikan meja servis dan memperbarui status perbaikan.', 'working_hours' => 'Senin–Sabtu · 10.00–17.00', 'monthly_wage_min' => 1700000, 'monthly_wage_max' => 2200000, 'address' => 'Jl. Pasar Telukagung No. 3', 'location' => 'Desa Telukagung, Indramayu'],
            ],
            [
                'slug' => 'admin-toko-online',
                'name' => 'Admin Toko Online',
                'category' => 'admin',
                'description' => 'Belajar mengelola katalog, pesanan, dan layanan pelanggan toko online.',
                'lesson_title' => 'Dasar Administrasi Toko Online',
                'practice_points' => ['Perbarui nama, harga, dan detail produk dengan teliti.', 'Catat pesanan masuk dan status pemrosesan.', 'Jawab pertanyaan pelanggan dengan sopan.'],
                'duration_minutes' => 50,
                'level' => 'Pemula',
                'questions' => [
                    ['question' => 'Informasi apa yang penting dicantumkan pada katalog produk?', 'options' => ['A' => 'Nama dan detail produk yang jelas', 'B' => 'Hanya warna latar', 'C' => 'Data pribadi pembeli'], 'correct_option' => 'A'],
                    ['question' => 'Bagaimana merespons pertanyaan pelanggan?', 'options' => ['A' => 'Dengan informasi sopan dan sesuai fakta', 'B' => 'Mengabaikan semua pesan', 'C' => 'Meminta kata sandi pelanggan'], 'correct_option' => 'A'],
                ],
                'job' => ['business_name' => 'Toko Oleh-Oleh Indramayu', 'title' => 'Admin toko online', 'description' => 'Membantu pengelolaan pesanan produk lokal melalui toko online.', 'daily_tasks' => 'Memperbarui katalog, mencatat pesanan, menjawab pertanyaan pelanggan dan membantu proses pengiriman.', 'working_hours' => 'Senin–Jumat · 08.00–15.00', 'monthly_wage_min' => 1800000, 'monthly_wage_max' => 2400000, 'address' => 'Jl. Raya Telukagung No. 21', 'location' => 'Desa Telukagung, Indramayu'],
            ],
        ];

        foreach ($courses as $courseData) {
            $questions = $courseData['questions'];
            $jobData = $courseData['job'];
            unset($courseData['questions'], $courseData['job']);

            $course = Course::updateOrCreate(
                ['slug' => $courseData['slug']],
                [...$courseData, 'is_active' => true],
            );

            foreach ($questions as $position => $question) {
                QuizQuestion::updateOrCreate(
                    ['course_id' => $course->id, 'position' => $position + 1],
                    $question,
                );
            }

            JobListing::updateOrCreate(
                ['course_id' => $course->id],
                [...$jobData, 'course_id' => $course->id, 'is_active' => true],
            );

            CourseMaterial::firstOrCreate(
                ['course_id' => $course->id, 'position' => 1],
                $materials[$course->slug],
            );
        }
    }
}
