<script setup>
import { onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AccordionCard from '../Components/AccordionCard.vue';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({ courses: Array, applications: Array, statuses: Array, news: Array, users: Array, jobs: Array, statistics: Object });
const statusLabel = (status) => props.statuses.find((option) => option.value === status)?.label || status;
const newsImagePreviews = reactive({});
const newsImageInputs = reactive({});
const newNewsImageInput = ref(null);
const allowedNewsImageExtensions = ['jpg', 'jpeg', 'png', 'webp'];
const allowedNewsImageTypes = ['image/jpeg', 'image/pjpeg', 'image/png', 'image/webp'];
const maxNewsImageSize = 2 * 1024 * 1024;

function releaseNewsImagePreview(key) {
    const preview = newsImagePreviews[key];

    if (preview) {
        URL.revokeObjectURL(preview);
        delete newsImagePreviews[key];
    }
}

function selectNewsImage(event, form, key) {
    const input = event.currentTarget;
    const image = input.files?.[0];
    if (!image) return;

    const extension = image.name.split('.').pop()?.toLowerCase();
    const mimeType = image.type.toLowerCase();
    const error = image.size > maxNewsImageSize
        ? 'Ukuran gambar maksimal 2 MB.'
        : !allowedNewsImageExtensions.includes(extension) || (mimeType && !allowedNewsImageTypes.includes(mimeType))
            ? 'Format gambar harus JPG, JPEG, PNG, atau WEBP.'
            : null;

    if (error) {
        form.image = null;
        releaseNewsImagePreview(key);
        form.setError('image', error);
        input.value = '';
        return;
    }

    form.clearErrors('image');
    form.image = image;
    releaseNewsImagePreview(key);
    newsImagePreviews[key] = URL.createObjectURL(image);
}

function clearNewsImage(form, key, input) {
    form.image = null;
    form.clearErrors('image');
    releaseNewsImagePreview(key);
    if (input) input.value = '';
}

function openNewsImagePicker(input) {
    input?.click();
}

function saveNewsArticle(article) {
    const form = newsEditForms[article.id];
    if (form.errors.image) return;

    form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/news/${article.id}`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => clearNewsImage(form, article.id, newsImageInputs[article.id]),
    });
}

function createNewsArticle() {
    if (newsForm.errors.image) return;

    newsForm.post('/admin/news', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => clearNewsImage(newsForm, 'new', newNewsImageInput.value),
    });
}

function createQuizForm() {
    return useForm({
        question: '',
        options: { A: '', B: '', C: '', D: '' },
        correct_option: 'A',
    });
}

function submitAdminCourse() {
    courseForm.post('/admin/courses', {
        preserveScroll: true,
        onSuccess: () => {
            courseForm.reset();
            window.alert('Kelas berhasil ditambahkan.');
        },
        onError: (errors) => {
            window.alert(`Gagal menambahkan kelas: ${Object.values(errors)[0] || 'Periksa kembali data kelas.'}`);
        },
        onHttpException: (response) => {
            window.alert(`Gagal menambahkan kelas (HTTP ${response.status}). Periksa koneksi server/database, lalu coba lagi.`);
            return false;
        },
        onNetworkError: () => {
            window.alert('Gagal menambahkan kelas karena server tidak dapat dihubungi. Periksa koneksi server, lalu coba lagi.');
            return false;
        },
    });
}

const userForm = useForm({
    name: '', role: 'jobseeker', email: '', phone: '', password: '', password_confirmation: '',
    domicile: 'Desa Telukagung, Indramayu', primary_skill: '', business_name: '', business_address: '',
});
const courseForm = useForm({
    name: '', category: '', icon: '☕', description: '', lesson_title: '', practice_points: [''],
    duration_minutes: '', level: 'Pemula', passing_score: 80, max_attempts: 3,
    is_active: false, thumbnail: null,
});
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
    business_name: '',
    address: '',
    location: '',
    is_active: false,
});
const partnerStatusForms = reactive({});
const expandedAccordions = reactive({});
const quizForms = reactive(Object.fromEntries(props.courses.map((course) => [
    course.id,
    createQuizForm(),
])));
const courseForms = reactive(Object.fromEntries(props.courses.map((course) => [
    course.id,
    useForm({ passing_score: course.passing_score, max_attempts: course.max_attempts }),
])));
const statusForms = reactive(Object.fromEntries(props.applications.map((application) => [
    application.id,
    useForm({ status: application.status }),
])));
const materialForms = reactive(Object.fromEntries(props.courses.map((course) => [
    course.id,
    useForm({ title: '', format: 'article', body: '', source_url: '', source_name: '' }),
])));
const materialEditForms = reactive(Object.fromEntries(props.courses.flatMap((course) => course.materials.map((material) => [
    material.id,
    useForm({
        title: material.title,
        format: material.format,
        body: material.body || '',
        source_url: material.source_url || '',
        source_name: material.source_name || '',
    }),
]))));
const newsForm = useForm({ title: '', image: null, scope: 'desa', excerpt: '', body: '', source_name: '', source_url: '', is_published: true });
const newsEditForms = reactive(Object.fromEntries(props.news.map((article) => [
    article.id,
    useForm({
        title: article.title,
        image: null,
        scope: article.scope,
        excerpt: article.excerpt,
        body: article.body,
        source_name: article.source_name,
        source_url: article.source_url || '',
        is_published: article.is_published,
    }),
])));

watch(() => props.courses, (courses) => {
    for (const course of courses) {
        quizForms[course.id] ||= createQuizForm();

        if (!materialForms[course.id]) {
            materialForms[course.id] = useForm({ title: '', format: 'article', body: '', source_url: '', source_name: '' });
        }

        for (const material of course.materials) {
            if (!materialEditForms[material.id]) {
                materialEditForms[material.id] = useForm({
                    title: material.title,
                    format: material.format,
                    body: material.body || '',
                    source_url: material.source_url || '',
                    source_name: material.source_name || '',
                });

                watch(() => props.applications, (applications) => {
                    for (const application of applications) {
                        if (!statusForms[application.id]) {
                            statusForms[application.id] = useForm({ status: application.status });
                        } else if (!statusForms[application.id].processing) {
                            statusForms[application.id].status = application.status;
                        }
                    }
                });
            }
        }
    }
}, { immediate: true });

function saveAdminMaterial(materialId) {
    const form = materialEditForms[materialId];
    form.put(`/admin/materials/${materialId}`, {
        preserveScroll: true,
        onSuccess: () => {
            form.defaults();
            expandedAccordions[`material-${materialId}`] = false;
        },
    });
}

function addAdminQuizQuestion(courseId) {
    const form = quizForms[courseId];
    form.transform((data) => ({
        ...data,
        options: Object.fromEntries(Object.entries(data.options).filter(([, value]) => value.trim())),
    })).post(`/admin/courses/${courseId}/questions`, {
        preserveScroll: true,
        onSuccess: () => form.reset('question', 'options', 'correct_option'),
    });
}

watch(() => props.news, (articles) => {
    for (const article of articles) {
        if (!newsEditForms[article.id]) {
            newsEditForms[article.id] = useForm({
                title: article.title,
                image: null,
                scope: article.scope,
                excerpt: article.excerpt,
                body: article.body,
                source_name: article.source_name,
                source_url: article.source_url || '',
                is_published: article.is_published,
            });
        }
    }
}, { immediate: true });

watch(() => props.users, (accounts) => {
    for (const account of accounts.filter((item) => item.role === 'partner')) {
        partnerStatusForms[account.id] ||= useForm({ reason: '' });
    }
}, { immediate: true });

let adminPoll;
onMounted(() => {
    adminPoll = router.poll(5000, {
        only: ['courses', 'applications', 'news', 'users', 'jobs', 'statistics'],
        preserveScroll: true,
    });
});
onUnmounted(() => {
    adminPoll?.destroy();
    for (const preview of Object.values(newsImagePreviews)) {
        URL.revokeObjectURL(preview);
    }
});
</script>

<template>
    <Head title="Panel admin" />
    <AppLayout>
        <section class="page-title-row">
            <div><span class="eyebrow eyebrow-mint">PENGELOLAAN PLATFORM</span><h1>Panel admin</h1><p>Kelola berita desa, materi kelas, evaluasi, dan status lamaran.</p></div>
        </section>

        <section id="overview" class="content-section workspace-overview">
            <div class="section-heading"><div><h2>Ringkasan sistem</h2><p>Statistik seluruh aktivitas platform.</p></div></div>
            <div class="course-grid">
                <article class="panel"><strong>{{ statistics.jobseekers }}</strong><p class="muted">Pencari kerja</p></article>
                <article class="panel"><strong>{{ statistics.partners }}</strong><p class="muted">Mitra UMKM</p></article>
                <article class="panel"><strong>{{ statistics.jobs }}</strong><p class="muted">Lowongan</p></article>
                <article class="panel"><strong>{{ statistics.courses }}</strong><p class="muted">Kelas ({{ statistics.published_courses }} dipublikasi)</p></article>
                <article class="panel"><strong>{{ statistics.participants }}</strong><p class="muted">Peserta</p></article>
                <article class="panel"><strong>{{ statistics.applications }}</strong><p class="muted">Lamaran</p></article>
            </div>
            <div class="workspace-visual-grid">
                <article class="panel workspace-chart-card">
                    <div class="workspace-chart-heading"><div><span class="workspace-chart-icon">↗</span><div><h3>Publikasi kelas</h3><p>Perbandingan kelas terbit dan draft</p></div></div></div>
                    <div class="workspace-progress-track"><span class="workspace-progress-fill" :style="{ width: `${statistics.courses ? Math.round((statistics.published_courses / statistics.courses) * 100) : 0}%` }"></span></div>
                    <div class="workspace-chart-legend"><span><i class="legend-dot legend-green"></i>Terbit <strong>{{ statistics.published_courses }}</strong></span><span><i class="legend-dot legend-muted"></i>Draft <strong>{{ statistics.courses - statistics.published_courses }}</strong></span></div>
                </article>
                <article class="panel workspace-chart-card">
                    <div class="workspace-chart-heading"><div><span class="workspace-chart-icon">◷</span><div><h3>Status lamaran</h3><p>Distribusi lamaran yang masuk</p></div></div></div>
                    <div class="workspace-status-chart">
                        <span v-for="status in statuses" :key="status.value" :class="`chart-status-${status.value}`" :style="{ width: `${applications.length ? (applications.filter((application) => application.status === status.value).length / applications.length) * 100 : 0}%` }"></span>
                    </div>
                    <div class="workspace-chart-legend">
                        <span v-for="status in statuses" :key="status.value"><i class="legend-dot" :class="`chart-dot-${status.value}`"></i>{{ status.label }} <strong>{{ applications.filter((application) => application.status === status.value).length }}</strong></span>
                    </div>
                </article>
            </div>
        </section>

        <section id="users" class="content-section">
            <div class="section-heading"><div><h2>Kelola pengguna</h2><p>Tambahkan akun, verifikasi mitra, atau ubah status akun mitra dengan alasan.</p></div></div>
            <form class="panel admin-form-grid" @submit.prevent="userForm.post('/admin/users')">
                <div class="form-two-columns">
                    <label>Nama<input v-model="userForm.name"></label>
                    <label>Role<select v-model="userForm.role"><option value="jobseeker">Pencari Kerja</option><option value="partner">Mitra UMKM</option><option value="admin">Admin</option></select></label>
                </div>
                <div class="form-two-columns">
                    <label>Email<input v-model="userForm.email" type="email"></label>
                    <label>Nomor HP<input v-model="userForm.phone"></label>
                </div>
                <div class="form-two-columns">
                    <label>Password<input v-model="userForm.password" type="password"></label>
                    <label>Konfirmasi password<input v-model="userForm.password_confirmation" type="password"></label>
                </div>
                <label>Domisili<input v-model="userForm.domicile"></label>
                <template v-if="userForm.role === 'partner'">
                    <label>Nama UMKM<input v-model="userForm.business_name"></label>
                    <label>Alamat usaha<input v-model="userForm.business_address"></label>
                </template>
                <p v-for="error in Object.values(userForm.errors)" :key="error" class="field-error">{{ error }}</p>
                <button class="button button-primary" :disabled="userForm.processing">Tambah pengguna</button>
            </form>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>PENGGUNA</th><th>ROLE</th><th>STATUS</th><th>AKSI</th></tr></thead>
                    <tbody>
                        <tr v-for="account in users" :key="account.id">
                            <td><strong>{{ account.name }}</strong><small>{{ account.email || account.phone }}</small></td>
                            <td>{{ account.role }}</td>
                            <td>
                                {{ account.is_active ? 'Aktif' : 'Nonaktif' }}
                                <small v-if="account.role === 'partner' && account.deactivation_reason">Alasan: {{ account.deactivation_reason }}</small>
                            </td>
                            <td>
                                <form v-if="account.role === 'partner' && account.is_active" class="admin-form-grid" @submit.prevent="partnerStatusForms[account.id].patch(`/admin/users/${account.id}/deactivate`, { preserveScroll: true })">
                                    <label>Alasan penonaktifan<input v-model="partnerStatusForms[account.id].reason" required minlength="10" maxlength="1000"></label>
                                    <p v-if="partnerStatusForms[account.id].errors.reason" class="field-error">{{ partnerStatusForms[account.id].errors.reason }}</p>
                                    <button type="submit" class="text-button delete-button" :disabled="partnerStatusForms[account.id].processing">Nonaktifkan mitra</button>
                                </form>
                                <button v-else-if="account.role === 'partner'" type="button" class="text-button" @click="router.patch(`/admin/users/${account.id}/activate`, {}, { preserveScroll: true })">Aktifkan mitra</button>
                                <button v-else type="button" class="text-button delete-button" @click="router.delete(`/admin/users/${account.id}`, { preserveScroll: true })">Hapus akun</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="news" class="content-section news-management">
            <div class="section-heading"><div><h2>Kelola berita</h2><p>Publikasikan informasi desa maupun berita dari luar dengan sumber yang jelas.</p></div></div>
            <form class="panel admin-form-grid news-compose-form" @submit.prevent="createNewsArticle">
                <div class="news-compose-heading">
                    <span class="news-compose-kicker">PUBLIKASI</span>
                    <h3 class="admin-form-title">Tulis berita</h3>
                    <p>Lengkapi informasi dan sumber berita sebelum menyimpan.</p>
                </div>
                <label class="news-field-wide">Judul<input v-model="newsForm.title" maxlength="180"></label>
                <p v-if="newsForm.errors.title" class="field-error news-form-error">{{ newsForm.errors.title }}</p>
                <div class="news-image-field news-field-wide">
                    <span class="news-image-label">Gambar Berita</span>
                    <input
                        ref="newNewsImageInput"
                        class="news-image-file"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        aria-label="Pilih gambar berita"
                        @change="selectNewsImage($event, newsForm, 'new')"
                    >
                    <div class="news-image-picker">
                        <img v-if="newsImagePreviews.new" class="news-image-preview" :src="newsImagePreviews.new" alt="Preview gambar berita">
                        <div v-else class="news-image-empty"><span class="news-image-empty-icon">IMG</span><span>Preview gambar akan tampil di sini</span></div>
                        <div class="news-image-actions">
                            <p>JPG, JPEG, PNG, atau WEBP · Maksimal 2 MB</p>
                            <div>
                                <button type="button" class="button button-outline button-small" @click="openNewsImagePicker(newNewsImageInput)">{{ newsForm.image ? 'Ganti gambar' : 'Pilih gambar' }}</button>
                                <button v-if="newsForm.image || newsForm.errors.image" type="button" class="text-button news-remove-image-button" @click="clearNewsImage(newsForm, 'new', newNewsImageInput)">{{ newsForm.image ? 'Hapus pilihan' : 'Bersihkan pilihan' }}</button>
                            </div>
                        </div>
                    </div>
                    <p v-if="newsForm.errors.image" class="field-error">{{ newsForm.errors.image }}</p>
                </div>
                <label>Cakupan<select v-model="newsForm.scope"><option value="desa">Desa Telukagung</option><option value="luar">Wilayah sekitar / luar desa</option></select></label>
                <label class="news-field-wide">Ringkasan<textarea v-model="newsForm.excerpt" rows="2" maxlength="600"></textarea></label>
                <p v-if="newsForm.errors.excerpt" class="field-error news-form-error">{{ newsForm.errors.excerpt }}</p>
                <label class="news-field-wide">Isi berita<textarea v-model="newsForm.body" rows="6"></textarea></label>
                <p v-if="newsForm.errors.body" class="field-error news-form-error">{{ newsForm.errors.body }}</p>
                <div class="form-two-columns news-source-fields">
                    <label>Nama sumber<input v-model="newsForm.source_name" maxlength="160" placeholder="Contoh: Pemerintah Desa"></label>
                    <label>URL sumber (opsional)<input v-model="newsForm.source_url" type="url" placeholder="https://..."></label>
                </div>
                <p v-if="newsForm.errors.source_name || newsForm.errors.source_url" class="field-error news-form-error">{{ newsForm.errors.source_name || newsForm.errors.source_url }}</p>
                <label class="checkbox-label news-publish-toggle"><input v-model="newsForm.is_published" type="checkbox"> Terbitkan berita</label>
                <button class="button button-primary news-submit-button" :disabled="newsForm.processing">Simpan berita</button>
            </form>

            <div v-if="news.length" class="admin-item-list news-item-list">
                <form v-for="article in news" :key="article.id" class="panel admin-item-card news-item-card" @submit.prevent="saveNewsArticle(article)">
                    <div class="admin-item-heading news-item-heading">
                        <div class="news-item-title">
                            <h3>{{ article.title }}</h3>
                            <div class="news-item-badges">
                                <span class="news-scope-badge">{{ article.scope === 'desa' ? 'Desa Telukagung' : 'Wilayah sekitar / luar desa' }}</span>
                                <span class="news-status-badge" :class="article.is_published ? 'news-status-published' : 'news-status-draft'">{{ article.is_published ? 'Terbit' : 'Draf' }}</span>
                            </div>
                        </div>
                        <button type="button" class="text-button delete-button news-delete-button" @click="router.delete(`/admin/news/${article.id}`, { preserveScroll: true })">Hapus berita</button>
                    </div>
                    <label>Judul<input v-model="newsEditForms[article.id].title"></label>
                    <div class="news-image-field news-field-wide">
                        <span class="news-image-label">Gambar Berita</span>
                        <input
                            :ref="(element) => { newsImageInputs[article.id] = element }"
                            class="news-image-file"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            :aria-label="`Pilih gambar berita untuk ${article.title}`"
                            @change="selectNewsImage($event, newsEditForms[article.id], article.id)"
                        >
                        <div class="news-image-picker">
                            <img v-if="newsImagePreviews[article.id] || article.image_url" class="news-image-preview" :src="newsImagePreviews[article.id] || article.image_url" alt="Preview gambar berita">
                            <div v-else class="news-image-empty"><span class="news-image-empty-icon">IMG</span><span>Belum ada gambar berita</span></div>
                            <div class="news-image-actions">
                                <p>JPG, JPEG, PNG, atau WEBP · Maksimal 2 MB</p>
                                <div>
                                    <button type="button" class="button button-outline button-small" @click="openNewsImagePicker(newsImageInputs[article.id])">{{ newsImagePreviews[article.id] || article.image_url ? 'Ganti gambar' : 'Pilih gambar' }}</button>
                                    <button v-if="newsEditForms[article.id].image || newsEditForms[article.id].errors.image" type="button" class="text-button news-remove-image-button" @click="clearNewsImage(newsEditForms[article.id], article.id, newsImageInputs[article.id])">{{ newsEditForms[article.id].image ? 'Hapus pilihan' : 'Bersihkan pilihan' }}</button>
                                </div>
                            </div>
                        </div>
                        <p v-if="newsEditForms[article.id].errors.image" class="field-error">{{ newsEditForms[article.id].errors.image }}</p>
                    </div>
                    <label>Cakupan<select v-model="newsEditForms[article.id].scope"><option value="desa">Desa Telukagung</option><option value="luar">Wilayah sekitar / luar desa</option></select></label>
                    <label class="news-field-wide">Ringkasan<textarea v-model="newsEditForms[article.id].excerpt" rows="2"></textarea></label>
                    <label class="news-field-wide">Isi berita<textarea v-model="newsEditForms[article.id].body" rows="5"></textarea></label>
                    <div class="form-two-columns news-source-fields news-field-wide">
                        <label>Nama sumber<input v-model="newsEditForms[article.id].source_name"></label>
                        <label>URL sumber<input v-model="newsEditForms[article.id].source_url" type="url"></label>
                    </div>
                    <label class="checkbox-label news-publish-toggle news-field-wide"><input v-model="newsEditForms[article.id].is_published" type="checkbox"> Terbitkan berita</label>
                    <button class="button button-outline button-small news-save-button" :disabled="newsEditForms[article.id].processing">Simpan perubahan</button>
                    <p v-for="error in Object.values(newsEditForms[article.id].errors)" :key="error" class="field-error news-edit-error">{{ error }}</p>
                </form>
            </div>
            <p v-else class="empty-state">Belum ada berita. Berita baru akan tampil di dashboard setelah diterbitkan.</p>
        </section>

        <section id="courses" class="content-section">
            <div class="section-heading"><div><h2>Tambah kelas pelatihan</h2><p>Buat kelas baru di katalog dengan materi utama dan pengaturan kuis.</p></div></div>
            <form class="panel partner-job-form" @submit.prevent="submitAdminCourse">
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
        </section>

        <section id="materials" class="content-section">
            <div class="section-heading"><div><h2>Materi pembelajaran per kelas</h2><p>Tambahkan artikel atau tautan video. Peserta harus menyelesaikan seluruh materi sebelum kuis.</p></div></div>
            <div class="admin-course-grid">
                <article v-for="course in courses" :key="course.id" class="panel material-admin-card">
                    <div class="admin-item-heading">
                        <h3>{{ course.name }}</h3>
                        <button v-if="course.created_by_role === 'admin'" type="button" class="text-button delete-button" @click="router.delete(`/admin/courses/${course.id}`, { preserveScroll: true })">Hapus kelas</button>
                        <span v-else class="muted">Dikelola oleh mitra {{ course.partner?.business_name || '' }}</span>
                    </div>
                    <template v-if="course.created_by_role === 'admin'">
                        <form class="admin-form-grid" @submit.prevent="materialForms[course.id].post(`/admin/courses/${course.id}/materials`, { preserveScroll: true, onSuccess: () => materialForms[course.id].reset() })">
                            <label>Judul materi<input v-model="materialForms[course.id].title" maxlength="180"></label>
                            <label>Format<select v-model="materialForms[course.id].format"><option value="article">Artikel</option><option value="video">Video</option></select></label>
                            <label v-if="materialForms[course.id].format === 'article'">Isi artikel<textarea v-model="materialForms[course.id].body" rows="5"></textarea></label>
                            <label v-else>URL video<input v-model="materialForms[course.id].source_url" type="url" placeholder="https://..."></label>
                            <label>Nama sumber (opsional)<input v-model="materialForms[course.id].source_name" maxlength="160"></label>
                            <p v-for="error in Object.values(materialForms[course.id].errors)" :key="error" class="field-error">{{ error }}</p>
                            <button class="button button-primary button-small" :disabled="materialForms[course.id].processing">Tambah materi</button>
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
                                <form class="admin-form-grid" @submit.prevent="saveAdminMaterial(material.id)">
                                    <label>Judul materi<input v-model="materialEditForms[material.id].title" maxlength="180"></label>
                                    <label>Format<select v-model="materialEditForms[material.id].format"><option value="article">Artikel</option><option value="video">Video</option></select></label>
                                    <label v-if="materialEditForms[material.id].format === 'article'">Isi artikel<textarea v-model="materialEditForms[material.id].body" rows="4"></textarea></label>
                                    <label v-else>URL video<input v-model="materialEditForms[material.id].source_url" type="url"></label>
                                    <label>Nama sumber<input v-model="materialEditForms[material.id].source_name"></label>
                                    <div class="admin-item-actions">
                                        <button class="button button-outline button-small" :disabled="materialEditForms[material.id].processing">Simpan materi</button>
                                        <button type="button" class="text-button delete-button" @click="router.delete(`/admin/materials/${material.id}`, { preserveScroll: true })">Hapus</button>
                                    </div>
                                    <p v-for="error in Object.values(materialEditForms[material.id].errors)" :key="error" class="field-error">{{ error }}</p>
                                </form>
                            </AccordionCard>
                            <p v-if="!course.materials.length" class="muted">Belum ada materi aktif di kelas ini.</p>
                        </div>
                    </template>
                    <div v-else class="admin-material-list">
                        <AccordionCard
                            v-for="(material, index) in course.materials"
                            :key="material.id"
                            :identifier="`Materi ${index + 1}`"
                            :title="material.title"
                            :format="material.format === 'video' ? 'VIDEO' : 'ARTIKEL'"
                            status="Tersimpan"
                            :expanded="Boolean(expandedAccordions['material-' + material.id])"
                            @toggle="expandedAccordions['material-' + material.id] = !expandedAccordions['material-' + material.id]"
                        >
                            <p v-if="material.format === 'article'" class="material-article">{{ material.body }}</p>
                            <p v-else class="material-detail-source"><a :href="material.source_url" target="_blank" rel="noreferrer">{{ material.source_url }}</a></p>
                            <p v-if="material.source_name" class="material-detail-source">Sumber: {{ material.source_name }}</p>
                        </AccordionCard>
                        <p v-if="!course.materials.length" class="muted">Belum ada materi.</p>
                    </div>
                    <AccordionCard
                        :identifier="'Kuis kelas'"
                        :title="`${course.questions.length} pertanyaan`"
                        format="KUIS"
                        :status="`${course.passing_score}% KKM`"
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
                            <form v-if="course.created_by_role === 'admin'" class="partner-job-form" @submit.prevent="addAdminQuizQuestion(course.id)">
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
                                <button class="button button-primary button-small" :disabled="quizForms[course.id].processing">Tambah soal</button>
                            </form>
                        </div>
                    </AccordionCard>
                </article>
            </div>
        </section>

        <section id="quiz-settings" class="content-section">
            <div class="section-heading"><div><h2>Pengaturan kuis per kelas</h2><p>Nilai lulus menggunakan aturan nilai peserta ≥ KKM.</p></div></div>
            <div class="admin-course-grid">
                <form v-for="course in courses.filter((item) => item.created_by_role === 'admin')" :key="course.id" class="panel settings-card" @submit.prevent="courseForms[course.id].put(`/admin/courses/${course.id}/quiz-settings`)">
                    <h3>{{ course.name }}</h3><p class="muted">{{ course.questions_count }} pertanyaan · termasuk percobaan pertama</p>
                    <label :for="`kkm-${course.id}`">Nilai KKM</label>
                    <input :id="`kkm-${course.id}`" v-model="courseForms[course.id].passing_score" type="number" min="0" max="100">
                    <p v-if="courseForms[course.id].errors.passing_score" class="field-error">{{ courseForms[course.id].errors.passing_score }}</p>
                    <label :for="`attempts-${course.id}`">Jumlah percobaan maksimum</label>
                    <input :id="`attempts-${course.id}`" v-model="courseForms[course.id].max_attempts" type="number" min="1" max="255">
                    <p v-if="courseForms[course.id].errors.max_attempts" class="field-error">{{ courseForms[course.id].errors.max_attempts }}</p>
                    <button class="button button-primary full-width" :disabled="courseForms[course.id].processing">Simpan pengaturan</button>
                </form>
            </div>
        </section>

        <section id="jobs" class="content-section">
            <div class="section-heading"><div><h2>Kelola seluruh lowongan UMKM</h2><p>Aktifkan, nonaktifkan, atau hapus lowongan dari seluruh mitra.</p></div></div>
            <form class="panel partner-job-form" @submit.prevent="jobForm.post('/admin/jobs', { preserveScroll: true })">
                <label>Kelas keterampilan terkait
                    <select v-model="jobForm.course_id">
                        <option value="">Tidak terkait kelas</option>
                        <option v-for="course in courses" :key="course.id" :value="course.id">{{ course.name }}</option>
                    </select>
                </label>
                <label>Nama UMKM<input v-model="jobForm.business_name" maxlength="160"></label>
                <label>Alamat usaha<input v-model="jobForm.address" maxlength="255"></label>
                <label>Lokasi<input v-model="jobForm.location" maxlength="160"></label>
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
                <label class="checkbox-label"><input v-model="jobForm.is_active" type="checkbox"> Publikasikan lowongan</label>
                <p v-for="error in Object.values(jobForm.errors)" :key="error" class="field-error">{{ error }}</p>
                <button class="button button-primary" :disabled="jobForm.processing">Tambahkan lowongan UMKM</button>
            </form>
            <div v-if="jobs.length" class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>POSISI / UMKM</th><th>LOKASI</th><th>GAJI</th><th>STATUS</th><th>AKSI</th></tr></thead>
                    <tbody>
                        <tr v-for="job in jobs" :key="job.id">
                            <td><strong>{{ job.title }}</strong><small>{{ job.business_name }} · {{ job.applications_count }} pelamar</small></td>
                            <td>{{ job.location }}</td>
                            <td>Rp{{ Number(job.monthly_wage_min).toLocaleString('id-ID') }}–Rp{{ Number(job.monthly_wage_max).toLocaleString('id-ID') }}</td>
                            <td>{{ job.is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td>
                                <template v-if="job.created_by_role === 'admin'">
                                    <button type="button" class="text-button" @click="router.patch(`/admin/jobs/${job.id}/availability`, { is_active: !job.is_active }, { preserveScroll: true })">{{ job.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    <button type="button" class="text-button delete-button" @click="router.delete(`/admin/jobs/${job.id}`, { preserveScroll: true })">Hapus</button>
                                </template>
                                <span v-else class="muted">Dikelola oleh mitra</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="empty-state">Belum ada lowongan UMKM.</p>
        </section>

        <section id="applications" class="content-section">
            <div class="section-heading"><div><h2>Kelola status lamaran</h2><p>Perubahan status langsung tersimpan dan terlihat pada profil pencari kerja.</p></div></div>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>PENCARI KERJA</th><th>LOWONGAN / UMKM</th><th>SERTIFIKAT</th><th>STATUS LAMARAN</th></tr></thead>
                    <tbody>
                        <tr v-for="application in applications" :key="application.id">
                            <td>
                                <strong>{{ application.applicant_name || application.user?.name || 'Akun tidak tersedia' }}</strong>
                                <small>{{ application.user?.phone || application.user?.email }}</small>
                                <small>{{ application.applicant_birth_place || 'Tempat lahir belum tersimpan' }}, {{ application.applicant_date_of_birth || 'Tanggal lahir belum tersimpan' }}</small>
                                <small>{{ application.applicant_domicile || 'Domisili belum tersimpan' }} · {{ application.applicant_primary_skill || 'Keahlian belum tersimpan' }}</small>
                            </td>
                            <td>{{ application.job_listing?.title || 'Lowongan tidak tersedia' }}<small>{{ application.job_listing?.business_name }}</small></td>
                            <td>{{ application.certificate?.certificate_code || 'Sertifikat tidak tersedia' }}</td>
                            <td>
                                <select v-if="application.job_listing?.created_by_role === 'admin'" v-model="statusForms[application.id].status" @change="statusForms[application.id].patch(`/admin/applications/${application.id}`)" :aria-label="`Status lamaran ${application.applicant_name || application.user?.name || application.id}`">
                                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                                </select>
                                <span v-else class="status-pill" :class="`status-${application.status}`">{{ statusLabel(application.status) }} · dikelola mitra</span>
                            </td>
                        </tr>
                        <tr v-if="!applications.length"><td colspan="4" class="empty-state">Belum ada lamaran masuk.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppLayout>
</template>
