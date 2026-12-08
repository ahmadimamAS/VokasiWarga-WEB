<script setup>
import { onMounted, onUnmounted, reactive, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AccordionCard from '../Components/AccordionCard.vue';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({ courses: Array, ownedCourses: Array, jobs: Array, applications: Array, statistics: Object });
const user = usePage().props.auth.user;
const jobForm = useForm({
    course_id: props.courses[0]?.id ?? '',
    title: '',
    description: '',
    daily_tasks: '',
    working_hours: '',
    monthly_wage_min: '',
    monthly_wage_max: '',
    requirements: '',
    employment_type: '',
    vacancies: 1,
    application_deadline: '',
});
const courseForm = useForm({
    name: '', category: '', icon: '☕', description: '', lesson_title: '', practice_points: [''],
    duration_minutes: '', level: 'Pemula', passing_score: 80, max_attempts: 3,
    is_active: false, thumbnail: null,
});
const jobForms = reactive({});
const quizForms = reactive({});
const iconForms = reactive({});
const materialForms = reactive({});
const materialEditForms = reactive({});
const expandedAccordions = reactive({});

function createMaterialForm() {
    return useForm({
        title: '',
        format: 'article',
        body: '',
        source_url: '',
        source_name: '',
    });
}

function createQuizForm() {
    return useForm({
        question: '',
        options: { A: '', B: '', C: '', D: '' },
        correct_option: 'A',
    });
}

watch(() => props.ownedCourses, (courses) => {
    for (const course of courses) {
        quizForms[course.id] ||= createQuizForm();
        iconForms[course.id] ||= useForm({ icon: course.icon || '' });
        materialForms[course.id] ||= createMaterialForm();

        for (const material of course.materials) {
            materialEditForms[material.id] ||= useForm({
                title: material.title,
                format: material.format,
                body: material.body || '',
                source_url: material.source_url || '',
                source_name: material.source_name || '',
            });
        }
    }
}, { immediate: true });

function addQuizQuestion(courseId) {
    const form = quizForms[courseId];
    form.transform((data) => ({
        ...data,
        options: Object.fromEntries(Object.entries(data.options).filter(([, value]) => value.trim())),
    })).post(`/partner/courses/${courseId}/questions`, {
        preserveScroll: true,
        onSuccess: () => form.reset('question', 'options', 'correct_option'),
    });
}

function addCourseMaterial(courseId) {
    const form = materialForms[courseId];
    form.post(`/partner/courses/${courseId}/materials`, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function saveCourseMaterial(materialId) {
    const form = materialEditForms[materialId];
    form.put(`/partner/materials/${materialId}`, {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults();
            expandedAccordions[`material-${materialId}`] = false;
        },
    });
}

watch(() => props.jobs, (jobs) => {
    for (const job of jobs) {
        if (!jobForms[job.id]) {
            jobForms[job.id] = useForm({
                course_id: job.course_id,
                title: job.title,
                description: job.description,
                daily_tasks: job.daily_tasks,
                working_hours: job.working_hours,
                monthly_wage_min: job.monthly_wage_min,
                monthly_wage_max: job.monthly_wage_max,
                requirements: job.requirements || '',
                employment_type: job.employment_type || '',
                vacancies: job.vacancies || 1,
                application_deadline: job.application_deadline ? job.application_deadline.substring(0, 10) : '',
            });
        }
    }
}, { immediate: true });

function toggleAvailability(job) {
    router.patch(`/partner/jobs/${job.id}/availability`, { is_active: !job.is_active }, { preserveScroll: true });
}

let dashboardPoll;
onMounted(() => {
    dashboardPoll = router.poll(5000, {
        only: ['courses', 'ownedCourses', 'jobs', 'applications', 'statistics'],
        preserveScroll: true,
    });
});
onUnmounted(() => dashboardPoll?.destroy());
</script>

<template>
    <Head title="Panel Mitra UMKM" />
    <AppLayout>
        <section class="page-title-row">
            <div><span class="eyebrow eyebrow-mint">RUANG MITRA UMKM</span><h1>{{ user.business_name }}</h1><p>{{ user.business_address }} · Kelola lowongan untuk usaha Anda.</p></div>
            <span class="eyebrow eyebrow-lime">{{ jobs.length }} LOWONGAN</span>
        </section>

        <section id="overview" class="content-section workspace-overview">
            <div class="section-heading"><div><h2>Ringkasan dashboard</h2><p>Aktivitas usaha Anda pada VokasiWarga.</p></div></div>
            <div class="course-grid">
                <article class="panel"><strong>{{ statistics.courses }}</strong><p class="muted">Kelas dibuat</p></article>
                <article class="panel"><strong>{{ statistics.jobs }}</strong><p class="muted">Lowongan dibuat</p></article>
                <article class="panel"><strong>{{ statistics.applications }}</strong><p class="muted">Pelamar</p></article>
                <article class="panel"><strong>{{ statistics.participants }}</strong><p class="muted">Peserta pelatihan</p></article>
            </div>
            <div class="workspace-visual-grid">
                <article class="panel workspace-chart-card">
                    <div class="workspace-chart-heading"><div><span class="workspace-chart-icon">↗</span><div><h3>Aktivitas lowongan</h3><p>Status publikasi lowongan usaha</p></div></div></div>
                    <div class="workspace-progress-track"><span class="workspace-progress-fill" :style="{ width: `${jobs.length ? Math.round((jobs.filter((job) => job.is_active).length / jobs.length) * 100) : 0}%` }"></span></div>
                    <div class="workspace-chart-legend"><span><i class="legend-dot legend-green"></i>Aktif <strong>{{ jobs.filter((job) => job.is_active).length }}</strong></span><span><i class="legend-dot legend-muted"></i>Nonaktif <strong>{{ jobs.filter((job) => !job.is_active).length }}</strong></span></div>
                </article>
                <article class="panel workspace-chart-card">
                    <div class="workspace-chart-heading"><div><span class="workspace-chart-icon">◷</span><div><h3>Status pelamar</h3><p>Distribusi pelamar pada lowongan Anda</p></div></div></div>
                    <div class="workspace-status-chart">
                        <span class="chart-status-sent" :style="{ width: `${applications.length ? (applications.filter((application) => application.status === 'sent').length / applications.length) * 100 : 0}%` }"></span>
                        <span class="chart-status-processing" :style="{ width: `${applications.length ? (applications.filter((application) => application.status === 'processing').length / applications.length) * 100 : 0}%` }"></span>
                        <span class="chart-status-accepted" :style="{ width: `${applications.length ? (applications.filter((application) => application.status === 'accepted').length / applications.length) * 100 : 0}%` }"></span>
                        <span class="chart-status-rejected" :style="{ width: `${applications.length ? (applications.filter((application) => application.status === 'rejected').length / applications.length) * 100 : 0}%` }"></span>
                    </div>
                    <div class="workspace-chart-legend">
                        <span><i class="legend-dot chart-dot-sent"></i>Menunggu <strong>{{ applications.filter((application) => application.status === 'sent').length }}</strong></span>
                        <span><i class="legend-dot chart-dot-processing"></i>Diproses <strong>{{ applications.filter((application) => application.status === 'processing').length }}</strong></span>
                        <span><i class="legend-dot chart-dot-accepted"></i>Diterima <strong>{{ applications.filter((application) => application.status === 'accepted').length }}</strong></span>
                        <span><i class="legend-dot chart-dot-rejected"></i>Ditolak <strong>{{ applications.filter((application) => application.status === 'rejected').length }}</strong></span>
                    </div>
                </article>
            </div>
        </section>

        <section id="courses" class="content-section">
            <div class="section-heading"><div><h2>Kelola kelas pelatihan</h2><p>Setelah menyimpan kelas, tambahkan satu atau beberapa materi pada kartu kelas. Peserta wajib menyelesaikan semuanya sebelum kuis terbuka.</p></div></div>
            <form class="panel partner-job-form" @submit.prevent="courseForm.post('/partner/courses')">
                <label>Judul kelas<input v-model="courseForm.name" maxlength="180"></label>
                <label>Kategori<input v-model="courseForm.category" maxlength="120"></label>
                <label>Ikon kelas (emoji atau simbol)<input v-model="courseForm.icon" maxlength="20" placeholder="Contoh: ☕"></label>
                <label>Deskripsi<textarea v-model="courseForm.description" rows="3"></textarea></label>
                <label>Judul materi utama<input v-model="courseForm.lesson_title" maxlength="180"></label>
                <label>Poin praktik<input v-model="courseForm.practice_points[0]" placeholder="Contoh: Praktik menyeduh kopi"></label>
                <label>Thumbnail kelas<input type="file" accept="image/*" @change="courseForm.thumbnail = $event.target.files[0]"></label>
                <label class="checkbox-label"><input v-model="courseForm.is_active" type="checkbox"> Publikasikan langsung ke katalog</label>
                <div class="form-two-columns">
                    <label>Durasi (menit)<input v-model="courseForm.duration_minutes" type="number" min="1"></label>
                    <label>Tingkat<select v-model="courseForm.level"><option>Pemula</option><option>Menengah</option><option>Lanjutan</option></select></label>
                </div>
                <div class="form-two-columns">
                    <label>Nilai lulus<input v-model="courseForm.passing_score" type="number" min="0" max="100"></label>
                    <label>Percobaan maksimum<input v-model="courseForm.max_attempts" type="number" min="1" max="255"></label>
                </div>
                <p v-for="error in Object.values(courseForm.errors)" :key="error" class="field-error">{{ error }}</p>
                <button class="button button-primary" :disabled="courseForm.processing">{{ courseForm.is_active ? 'Publikasikan kelas' : 'Simpan sebagai draft' }}</button>
            </form>
            <div v-if="ownedCourses.length" class="partner-job-list">
                <article v-for="course in ownedCourses" :key="course.id" class="panel partner-job-card">
                    <div class="admin-item-heading">
                        <div><span class="course-symbol">{{ course.icon || '☕' }}</span><h3>{{ course.name }}</h3><span class="muted">{{ course.category }} · {{ course.materials.length }} materi · {{ course.enrollments_count || 0 }} peserta · {{ course.is_active ? 'Publik' : 'Draft' }}</span></div>
                        <button class="text-button delete-button" type="button" @click="router.delete(`/partner/courses/${course.id}`, { preserveScroll: true })">Hapus</button>
                    </div>
                    <button class="button button-outline button-small" type="button" @click="router.patch(`/partner/courses/${course.id}/availability`, { is_active: !course.is_active }, { preserveScroll: true })">{{ course.is_active ? 'Ambil dari katalog' : 'Publikasikan' }}</button>
                    <form class="partner-job-form" @submit.prevent="iconForms[course.id].put(`/partner/courses/${course.id}`, { preserveScroll: true })">
                        <label>Ubah ikon kelas<input v-model="iconForms[course.id].icon" maxlength="20" placeholder="Emoji atau simbol"></label>
                        <p v-for="error in Object.values(iconForms[course.id].errors)" :key="error" class="field-error">{{ error }}</p>
                        <button class="button button-outline button-small" :disabled="iconForms[course.id].processing">Simpan ikon</button>
                    </form>
                    <div class="admin-material-list">
                        <AccordionCard
                            v-for="(material, index) in course.materials"
                            :key="material.id"
                            :identifier="`Materi ${index + 1}`"
                            :title="materialEditForms[material.id].title"
                            :format="materialEditForms[material.id].format === 'video' ? 'VIDEO' : 'ARTIKEL'"
                            :status="materialEditForms[material.id].isDirty ? 'Perubahan belum disimpan' : 'Tersimpan'"
                            :dirty="materialEditForms[material.id].isDirty"
                            :expanded="Boolean(expandedAccordions['material-' + material.id])"
                            @toggle="expandedAccordions['material-' + material.id] = !expandedAccordions['material-' + material.id]"
                        >
                            <form class="admin-form-grid" @submit.prevent="saveCourseMaterial(material.id)">
                                <label>Judul materi<input v-model="materialEditForms[material.id].title" maxlength="180" required></label>
                                <label>Format
                                    <select v-model="materialEditForms[material.id].format">
                                        <option value="article">Artikel</option>
                                        <option value="video">Video</option>
                                    </select>
                                </label>
                                <label v-if="materialEditForms[material.id].format === 'article'">Isi artikel<textarea v-model="materialEditForms[material.id].body" rows="5" required></textarea></label>
                                <label v-else>URL video<input v-model="materialEditForms[material.id].source_url" type="url" placeholder="https://..." required></label>
                                <label>Nama sumber (opsional)<input v-model="materialEditForms[material.id].source_name" maxlength="160"></label>
                                <p v-for="error in Object.values(materialEditForms[material.id].errors)" :key="error" class="field-error">{{ error }}</p>
                                <div class="admin-item-actions">
                                    <button class="button button-outline button-small" :disabled="materialEditForms[material.id].processing">Simpan materi</button>
                                    <button type="button" class="text-button delete-button" @click="router.delete(`/partner/materials/${material.id}`, { preserveScroll: true })">Hapus materi</button>
                                </div>
                            </form>
                        </AccordionCard>
                        <p v-if="!course.materials.length" class="muted">Belum ada materi. Tambahkan materi agar peserta dapat memulai pembelajaran.</p>
                        <form class="partner-job-form" @submit.prevent="addCourseMaterial(course.id)">
                            <label>Judul materi<input v-model="materialForms[course.id].title" maxlength="180" required></label>
                            <label>Format
                                <select v-model="materialForms[course.id].format">
                                    <option value="article">Artikel</option>
                                    <option value="video">Video</option>
                                </select>
                            </label>
                            <label v-if="materialForms[course.id].format === 'article'">Isi artikel<textarea v-model="materialForms[course.id].body" rows="5" required></textarea></label>
                            <label v-else>URL video<input v-model="materialForms[course.id].source_url" type="url" placeholder="https://..." required></label>
                            <label>Nama sumber (opsional)<input v-model="materialForms[course.id].source_name" maxlength="160"></label>
                            <p v-for="error in Object.values(materialForms[course.id].errors)" :key="error" class="field-error">{{ error }}</p>
                            <button class="button button-primary button-small" :disabled="materialForms[course.id].processing">Tambah materi</button>
                        </form>
                    </div>
                    <AccordionCard
                        :identifier="'Kuis kelas'"
                        :title="`${course.questions.length} pertanyaan`"
                        :format="'KUIS'"
                        :status="`KKM ${course.passing_score}%`"
                        :expanded="Boolean(expandedAccordions['quiz-' + course.id])"
                        @toggle="expandedAccordions['quiz-' + course.id] = !expandedAccordions['quiz-' + course.id]"
                    >
                        <div class="admin-material-list">
                            <ul v-if="course.questions.length" class="quiz-question-list">
                                <li v-for="question in course.questions" :key="question.id" class="quiz-question">
                                    <strong>{{ question.question }}</strong>
                                    <ol>
                                        <li v-for="(answer, key) in question.options" :key="key">
                                            <strong>{{ key }}.</strong> {{ answer }}
                                            <span v-if="key === question.correct_option" class="quiz-correct-answer"> · Jawaban benar</span>
                                        </li>
                                    </ol>
                                </li>
                            </ul>
                            <p v-else class="muted">Belum ada pertanyaan kuis.</p>
                            <p class="material-detail-source">Maksimal percobaan: {{ course.max_attempts }} kali.</p>
                            <form class="partner-job-form" @submit.prevent="addQuizQuestion(course.id)">
                                <label>Pertanyaan<textarea v-model="quizForms[course.id].question" rows="2"></textarea></label>
                                <div v-for="(value, key) in quizForms[course.id].options" :key="key" class="form-two-columns">
                                    <label>Pilihan {{ key }}<input v-model="quizForms[course.id].options[key]"></label>
                                </div>
                                <label>Jawaban benar
                                    <select v-model="quizForms[course.id].correct_option">
                                        <option v-for="key in ['A', 'B', 'C', 'D']" :key="key" :value="key">{{ key }}</option>
                                    </select>
                                </label>
                                <p v-for="error in Object.values(quizForms[course.id].errors)" :key="error" class="field-error">{{ error }}</p>
                                <button class="button button-outline button-small" :disabled="quizForms[course.id].processing">Tambah soal</button>
                            </form>
                        </div>
                    </AccordionCard>
                </article>
            </div>
        </section>

        <section id="create-job" class="content-section">
            <div class="section-heading"><div><h2>Buat lowongan kerja</h2><p>Lowongan aktif langsung dapat ditemukan oleh pencari kerja yang tersertifikasi.</p></div></div>
            <form class="panel partner-job-form" @submit.prevent="jobForm.post('/partner/jobs')">
                <label>Kelas keterampilan terkait
                    <select v-model="jobForm.course_id">
                        <option v-for="course in courses" :key="course.id" :value="course.id">{{ course.name }}</option>
                    </select>
                </label>
                <label>Nama posisi<input v-model="jobForm.title" maxlength="160" placeholder="Contoh: Asisten barista"></label>
                <label>Deskripsi pekerjaan<textarea v-model="jobForm.description" rows="3"></textarea></label>
                <label>Tugas harian<textarea v-model="jobForm.daily_tasks" rows="3"></textarea></label>
                <label>Jam kerja<input v-model="jobForm.working_hours" maxlength="120" placeholder="Contoh: Senin–Jumat, 08.00–16.00"></label>
                <label>Jenis pekerjaan<input v-model="jobForm.employment_type" maxlength="80" placeholder="Contoh: Full-time"></label>
                <label>Persyaratan<textarea v-model="jobForm.requirements" rows="3"></textarea></label>
                <div class="form-two-columns">
                    <label>Gaji minimum per bulan (Rp)<input v-model="jobForm.monthly_wage_min" type="number" min="0"></label>
                    <label>Gaji maksimum per bulan (Rp)<input v-model="jobForm.monthly_wage_max" type="number" min="0"></label>
                </div>
                <div class="form-two-columns">
                    <label>Jumlah tenaga kerja<input v-model="jobForm.vacancies" type="number" min="1" max="1000"></label>
                    <label>Batas pendaftaran<input v-model="jobForm.application_deadline" type="date"></label>
                </div>
                <p v-for="error in Object.values(jobForm.errors)" :key="error" class="field-error">{{ error }}</p>
                <button class="button button-primary" :disabled="jobForm.processing || !courses.length">Terbitkan lowongan</button>
                <p v-if="!courses.length" class="empty-state">Belum ada kelas aktif untuk dikaitkan dengan lowongan.</p>
            </form>
        </section>

        <section id="jobs" class="content-section">
            <div class="section-heading"><div><h2>Lowongan milik usaha</h2><p>Informasi dan status lowongan hanya dapat diubah oleh pemiliknya.</p></div></div>
            <div v-if="jobs.length" class="partner-job-list">
                <article v-for="job in jobs" :key="job.id" class="panel partner-job-card">
                    <div class="admin-item-heading">
                        <div><h3>{{ job.title }}</h3><span class="muted">{{ job.course?.name || 'Kelas terkait tidak tersedia' }} · {{ job.applications_count }} pelamar</span></div>
                        <button class="button button-outline button-small" @click="toggleAvailability(job)">{{ job.is_active ? 'Tutup lowongan' : 'Buka kembali' }}</button>
                        <button class="text-button delete-button" type="button" @click="router.delete(`/partner/jobs/${job.id}`, { preserveScroll: true })">Hapus</button>
                    </div>
                    <form v-if="jobForms[job.id]" class="partner-job-form" @submit.prevent="jobForms[job.id].put(`/partner/jobs/${job.id}`)">
                        <label>Kelas keterampilan terkait
                            <select v-model="jobForms[job.id].course_id">
                                <option v-for="course in courses" :key="course.id" :value="course.id">{{ course.name }}</option>
                            </select>
                        </label>
                        <label>Nama posisi<input v-model="jobForms[job.id].title" maxlength="160"></label>
                        <label>Deskripsi pekerjaan<textarea v-model="jobForms[job.id].description" rows="3"></textarea></label>
                        <label>Tugas harian<textarea v-model="jobForms[job.id].daily_tasks" rows="3"></textarea></label>
                        <label>Jam kerja<input v-model="jobForms[job.id].working_hours" maxlength="120"></label>
                        <label>Jenis pekerjaan<input v-model="jobForms[job.id].employment_type" maxlength="80"></label>
                        <label>Persyaratan<textarea v-model="jobForms[job.id].requirements" rows="3"></textarea></label>
                        <div class="form-two-columns">
                            <label>Gaji minimum per bulan (Rp)<input v-model="jobForms[job.id].monthly_wage_min" type="number" min="0"></label>
                            <label>Gaji maksimum per bulan (Rp)<input v-model="jobForms[job.id].monthly_wage_max" type="number" min="0"></label>
                        </div>
                        <div class="form-two-columns">
                            <label>Jumlah tenaga kerja<input v-model="jobForms[job.id].vacancies" type="number" min="1" max="1000"></label>
                            <label>Batas pendaftaran<input v-model="jobForms[job.id].application_deadline" type="date"></label>
                        </div>
                        <p v-for="error in Object.values(jobForms[job.id].errors)" :key="error" class="field-error">{{ error }}</p>
                        <button class="button button-outline button-small" :disabled="jobForms[job.id].processing">Simpan perubahan</button>
                    </form>
                </article>
            </div>
            <p v-else class="empty-state">Anda belum memiliki lowongan. Gunakan formulir di atas untuk menerbitkan lowongan pertama.</p>
        </section>

        <section id="applications" class="content-section">
            <div class="section-heading"><div><h2>Kelola pelamar</h2><p>Hanya lamaran pada lowongan milik usaha Anda yang ditampilkan.</p></div></div>
            <div v-if="applications.length" class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>PENCARI KERJA</th><th>LOWONGAN / UMKM</th><th>SERTIFIKAT</th><th>STATUS LAMARAN</th></tr></thead>
                    <tbody>
                        <tr v-for="application in applications" :key="application.id">
                            <td>
                                <strong>{{ application.applicant_name || application.user.name }}</strong>
                                <small>{{ application.user.phone || application.user.email }}</small>
                                <small>{{ application.applicant_birth_place || application.user?.birth_place || 'Tempat lahir belum tersimpan' }}, {{ application.applicant_date_of_birth || application.user?.date_of_birth || 'Tanggal lahir belum tersimpan' }}</small>
                                <small>{{ application.applicant_domicile || application.user?.domicile || 'Domisili belum tersimpan' }} · {{ application.applicant_primary_skill || application.user?.primary_skill || 'Keahlian belum tersimpan' }}</small>
                            </td>
                            <td><strong>{{ application.job_listing.title }}</strong><small>{{ application.job_listing.business_name }}</small></td>
                            <td>
                                {{ application.certificate?.certificate_code || 'Sertifikat tidak tersedia' }}
                            </td>
                            <td>
                                <select :value="application.status" @change="router.patch(`/partner/applications/${application.id}`, { status: $event.target.value }, { preserveScroll: true })">
                                    <option value="sent" disabled>Menunggu keputusan</option>
                                    <option value="processing">Sedang diproses</option>
                                    <option value="accepted">Diterima</option>
                                    <option value="rejected">Tidak diterima</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="empty-state">Belum ada lamaran pada lowongan Anda.</p>
        </section>
    </AppLayout>
</template>
