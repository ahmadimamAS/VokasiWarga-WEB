<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({ courses: Array });
const user = usePage().props.auth.user;
const search = ref('');
const category = ref('');
const categories = computed(() => [...new Set(props.courses.map((course) => course.category).filter(Boolean))].sort());
const filteredCourses = computed(() => props.courses.filter((course) => {
    const keyword = search.value.toLowerCase();
    return (!keyword || `${course.name} ${course.description} ${course.category}`.toLowerCase().includes(keyword))
        && (!category.value || course.category === category.value);
}));

let catalogPoll;
onMounted(() => {
    catalogPoll = router.poll(5000, { only: ['courses'], preserveScroll: true });
});
onUnmounted(() => catalogPoll?.destroy());
</script>

<template>
    <Head title="Katalog kelas vokasi gratis" />
    <AppLayout>
        <section class="page-title-row catalog-title">
            <div>
                <span class="eyebrow eyebrow-mint">KATALOG KELAS</span>
                <h1>Kelas vokasi gratis</h1>
                <p>Lihat kelas vokasi gratis. Masuk sebagai pencari kerja untuk mulai belajar.</p>
            </div>
            <span class="eyebrow eyebrow-lime">{{ filteredCourses.length }} KELAS TERSEDIA</span>
        </section>

        <section class="content-section catalog-filter">
            <input v-model="search" type="search" placeholder="Cari nama atau deskripsi kelas">
            <select v-model="category">
                <option value="">Semua kategori</option>
                <option v-for="item in categories" :key="item" :value="item">{{ item }}</option>
            </select>
        </section>

        <section v-if="filteredCourses.length" class="course-grid catalog-course-grid" aria-label="Daftar kelas vokasi gratis">
            <article v-for="(course, index) in filteredCourses" :key="course.id" class="course-card">
                <div class="course-band" :class="`course-tone-${index % 4}`">
                    <span class="course-symbol">{{ course.icon || ['☕', '✂', '▯', '⌂'][index % 4] }}</span>
                    <span class="level-pill">{{ user?.role === 'jobseeker' && course.enrollments.length ? 'Sedang belajar' : course.level }}</span>
                </div>
                <h3>{{ course.name }}</h3>
                <p>{{ course.description }}</p>
                <div class="course-meta">
                    <span>{{ course.materials_count }} materi</span>
                    <span>{{ course.questions_count }} soal</span>
                    <span>{{ course.duration_minutes }} menit</span>
                </div>
                <Link
                    v-if="user?.role === 'jobseeker'"
                    class="button full-width"
                    :class="course.enrollments.length ? 'button-primary' : 'button-outline'"
                    :href="`/courses/${course.slug}/learn`"
                >
                    {{ course.enrollments.length ? 'Lanjut Belajar' : 'Mulai Belajar' }}
                </Link>
                <Link v-else-if="!user" class="button button-outline full-width" href="/#account">
                    Masuk untuk ikut kelas
                </Link>
                <p v-else class="muted">Masuk dengan akun pencari kerja untuk ikut kelas.</p>
            </article>
        </section>
        <p v-else class="empty-state">Belum ada kelas vokasi yang tersedia saat ini.</p>
    </AppLayout>
</template>
