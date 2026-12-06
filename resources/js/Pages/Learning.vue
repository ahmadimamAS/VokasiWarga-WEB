<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({
    course: Object,
    completedMaterialIds: Array,
    allMaterialsCompleted: Boolean,
    attemptsUsed: Number,
    certificate: Object,
});
const form = useForm({ answers: {} });
const completionForm = useForm({});
const selectedMaterialId = ref(props.course.materials[0]?.id ?? null);
const completedIds = computed(() => new Set(props.completedMaterialIds));
const selectedMaterial = computed(() => props.course.materials.find((material) => material.id === selectedMaterialId.value));
const attemptsRemaining = computed(() => Math.max(0, props.course.max_attempts - props.attemptsUsed));

watch(() => props.course.materials, (materials) => {
    if (!materials.some((material) => material.id === selectedMaterialId.value)) {
        selectedMaterialId.value = materials[0]?.id ?? null;
    }
});

let learningPoll;
onMounted(() => {
    learningPoll = router.poll(5000, {
        only: ['course', 'completedMaterialIds', 'allMaterialsCompleted', 'attemptsUsed', 'certificate'],
        preserveScroll: true,
    });
});
onUnmounted(() => learningPoll?.destroy());

function submitQuiz() {
    form.post(`/courses/${props.course.slug}/attempts`);
}

function completeMaterial(material) {
    completionForm.post(`/courses/${props.course.slug}/materials/${material.id}/complete`, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${course.name} — Ruang Belajar`" />
    <AppLayout>
        <section class="page-title-row">
            <div><span class="eyebrow eyebrow-mint">KATALOG KELAS / RUANG BELAJAR</span><h1>{{ course.name }}</h1><p>Pelajari seluruh materi artikel atau video sebelum mengikuti kuis.</p></div>
            <span class="eyebrow eyebrow-lime">KELAS GRATIS · {{ course.duration_minutes }} MENIT</span>
        </section>
        <div class="learning-grid">
            <section class="panel lesson-panel">
                <div class="lesson-cover">
                    <div><span class="eyebrow eyebrow-lime">MATERI PEMBELAJARAN</span><h2>{{ selectedMaterial?.title || course.lesson_title }}</h2><p>{{ course.description }}</p></div>
                    <span class="lesson-art">{{ course.icon || '☕' }}</span>
                </div>
                <div class="material-progress">
                    <strong>{{ completedMaterialIds.length }} dari {{ course.materials.length }} materi selesai</strong>
                    <span>Selesaikan semua materi untuk membuka kuis.</span>
                </div>
                <div v-if="!course.materials.length" class="empty-state">Materi untuk kelas ini belum tersedia. Silakan kembali nanti.</div>
                <div v-else class="material-layout">
                    <nav class="material-list" aria-label="Daftar materi">
                        <button
                            v-for="(material, index) in course.materials"
                            :key="material.id"
                            type="button"
                            class="material-nav-item"
                            :class="{ active: selectedMaterialId === material.id }"
                            @click="selectedMaterialId = material.id"
                        >
                            <span class="material-nav-number">{{ String(index + 1).padStart(2, '0') }}</span>
                            <span class="material-nav-title">{{ material.title }}</span>
                            <span class="material-state">{{ completedIds.has(material.id) ? '✓' : material.format === 'video' ? '▶' : 'Baca' }}</span>
                        </button>
                    </nav>
                    <article v-if="selectedMaterial" class="material-content">
                        <div class="material-content-heading">
                            <span class="eyebrow eyebrow-peach">{{ selectedMaterial.format === 'video' ? 'VIDEO' : 'ARTIKEL' }}</span>
                            <span v-if="completedIds.has(selectedMaterial.id)" class="completed-label">Selesai</span>
                        </div>
                        <h3>{{ selectedMaterial.title }}</h3>
                        <p v-if="selectedMaterial.format === 'article'" class="material-article">{{ selectedMaterial.body }}</p>
                        <div v-else class="video-material">
                            <p>Pelajari materi video dari sumber berikut, lalu tandai selesai setelah menontonnya.</p>
                            <a class="button button-outline" :href="selectedMaterial.source_url" target="_blank" rel="noopener noreferrer">Buka video pembelajaran ↗</a>
                        </div>
                        <p v-if="selectedMaterial.source_name" class="material-source">Sumber: {{ selectedMaterial.source_name }}</p>
                        <button
                            v-if="!completedIds.has(selectedMaterial.id)"
                            class="button button-primary button-small"
                            :disabled="completionForm.processing"
                            @click="completeMaterial(selectedMaterial)"
                        >
                            {{ completionForm.processing ? 'Menyimpan…' : 'Tandai materi selesai' }}
                        </button>
                    </article>
                </div>
                <div v-if="course.practice_points?.length" class="practice-summary">
                    <h3>Ringkasan praktik</h3>
                    <ol class="practice-list">
                        <li v-for="(point, index) in course.practice_points" :key="point">
                            <span class="practice-number">0{{ index + 1 }}</span><div><strong>{{ point }}</strong><p>Gunakan langkah ini saat berlatih dan terapkan dengan teliti.</p></div>
                        </li>
                    </ol>
                </div>
            </section>

            <section class="panel quiz-panel">
                <div class="section-heading compact-heading"><div><h2>Kuis evaluasi</h2><p>Pilih satu jawaban untuk setiap pertanyaan.</p></div><span class="eyebrow eyebrow-peach">{{ course.questions.length }} PERTANYAAN</span></div>
                <div v-if="!allMaterialsCompleted" class="quiz-locked">
                    <span class="lock-icon">▣</span>
                    <strong>Kuis belum terbuka</strong>
                    <p>Selesaikan semua materi terlebih dahulu. Progres saat ini {{ completedMaterialIds.length }} dari {{ course.materials.length }} materi.</p>
                </div>
                <form v-else @submit.prevent="submitQuiz">
                    <fieldset v-for="(question, index) in course.questions" :key="question.id" class="question-block">
                        <legend>{{ String(index + 1).padStart(2, '0') }}. {{ question.question }}</legend>
                        <label v-for="(option, key) in question.options" :key="key" class="answer-option" :class="{ chosen: form.answers[question.id] === key }">
                            <input v-model="form.answers[question.id]" type="radio" :name="`question-${question.id}`" :value="key">
                            <span class="answer-letter">{{ key }}</span><span>{{ option }}</span>
                        </label>
                    </fieldset>
                    <p v-if="form.errors.answers" class="field-error">{{ form.errors.answers }}</p>
                    <p class="quiz-hint" v-if="!certificate">KKM {{ course.passing_score }} · {{ attemptsRemaining }} dari {{ course.max_attempts }} percobaan tersisa.</p>
                    <Link v-if="certificate" class="button button-primary full-width" :href="`/certificates/${certificate.id}`">Lihat Sertifikat</Link>
                    <button v-else class="button button-primary full-width" :disabled="form.processing || attemptsRemaining === 0">
                        {{ form.processing ? 'Memeriksa jawaban…' : attemptsRemaining === 0 ? 'Batas percobaan tercapai' : 'Selesaikan Kuis & Klaim Sertifikat' }}
                    </button>
                    <p v-if="attemptsRemaining === 0 && !certificate" class="field-error">Hubungi admin untuk meninjau kesempatan mengulang kuis.</p>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
