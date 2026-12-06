<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

defineProps({
    courses: Array,
    jobs: Array,
    news: Array,
    activeCourseCount: Number,
    certificateCount: Number,
});

const user = usePage().props.auth.user;
function wage(job) {
    return `Rp${(job.monthly_wage_min / 1000000).toFixed(1).replace('.', ',')}–${(job.monthly_wage_max / 1000000).toFixed(1).replace('.', ',')} juta/bulan`;
}
function formatDate(value) {
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(value));
}
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout>
        <section class="welcome-banner">
            <div>
                <span class="eyebrow eyebrow-lime">RUANG BELAJAR / PENCARI KERJA</span>
                <h1>Selamat datang, {{ user.name.split(' ')[0] }}!</h1>
                <p>Lanjutkan kelasmu atau jelajahi peluang kerja di sekitar {{ user.domicile }}.</p>
            </div>
            <div class="stats">
                <div><strong>{{ activeCourseCount }}</strong><span>Kelas aktif</span></div>
                <div><strong>{{ certificateCount }}</strong><span>Sertifikat</span></div>
            </div>
        </section>

        <section id="classes" class="content-section">
            <div class="section-heading">
                <div><h2>Katalog kelas vokasi gratis</h2><p>Pilih keterampilan praktis yang sesuai dengan minatmu.</p></div>
                <div class="section-heading-actions">
                    <span class="eyebrow eyebrow-mint">{{ courses.length }} KELAS TERSEDIA</span>
                    <Link class="text-link" href="/courses">Lihat katalog kelas →</Link>
                </div>
            </div>
            <div class="course-grid">
                <article v-for="(course, index) in courses" :key="course.id" class="course-card">
                    <div class="course-band" :class="`course-tone-${index % 4}`">
                        <span class="course-symbol">{{ course.icon || ['☕', '✂', '▯', '⌂'][index % 4] }}</span>
                        <span class="level-pill">{{ course.enrollments.length ? 'Sedang belajar' : course.level }}</span>
                    </div>
                    <h3>{{ course.name }}</h3>
                    <p>{{ course.description }}</p>
                    <div class="course-meta"><span>{{ course.materials_count }} materi</span><span>{{ course.questions_count }} soal</span></div>
                    <Link class="button full-width" :class="course.enrollments.length ? 'button-primary' : 'button-outline'" :href="`/courses/${course.slug}/learn`">
                        {{ course.enrollments.length ? 'Lanjut Belajar' : 'Mulai Belajar' }}
                    </Link>
                </article>
            </div>
        </section>

        <section id="jobs" class="content-section">
            <div class="section-heading">
                <div><h2>Lowongan Kerja UMKM</h2><p>Peluang lokal di sekitar domisili kamu.</p></div>
                <span class="eyebrow eyebrow-peach">TELUKAGUNG & SEKITARNYA</span>
            </div>
            <div class="job-grid">
                <article v-for="job in jobs" :key="job.id" class="job-card">
                    <img class="job-icon" :src="'/images/job-opportunity.svg'" alt="">
                    <div><h3>{{ job.title }}</h3><p>{{ job.business_name }} · {{ job.location }}</p><strong>{{ wage(job) }}</strong></div>
                </article>
            </div>
            <p v-if="!jobs.length" class="empty-state">Belum ada lowongan aktif untuk saat ini.</p>
        </section>

        <section id="news" class="content-section">
            <div class="section-heading">
                <div><h2>Berita terkini desa</h2><p>Informasi terbaru dari Telukagung dan wilayah sekitar.</p></div>
                <span class="eyebrow eyebrow-mint">BERITA TERPILIH</span>
            </div>
            <div v-if="news.length" class="news-grid">
                <article v-for="article in news" :key="article.id" class="news-card">
                    <img v-if="article.image_url" class="news-card-image" :src="article.image_url" :alt="`Gambar berita: ${article.title}`">
                    <div class="news-card-meta">
                        <span class="eyebrow" :class="article.scope === 'desa' ? 'eyebrow-mint' : 'eyebrow-peach'">{{ article.scope === 'desa' ? 'DESA TELUKAGUNG' : 'WILAYAH SEKITAR' }}</span>
                        <time :datetime="article.published_at">{{ formatDate(article.published_at) }}</time>
                    </div>
                    <h3>{{ article.title }}</h3>
                    <p>{{ article.excerpt }}</p>
                    <Link class="text-link" :href="`/news/${article.slug}`">Baca berita →</Link>
                </article>
            </div>
            <p v-else class="empty-state">Belum ada berita yang diterbitkan. Informasi akan muncul di sini setelah admin mempublikasikannya.</p>
        </section>
    </AppLayout>
</template>
