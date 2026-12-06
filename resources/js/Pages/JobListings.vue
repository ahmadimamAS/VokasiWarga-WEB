<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({ jobs: Array, certificates: Array, profileComplete: Boolean });
const search = ref('');
const user = usePage().props.auth.user;
const applicationForms = reactive(Object.fromEntries(props.jobs.map((job) => [
    job.id,
    useForm({ certificate_id: '' }),
])));
const filteredJobs = computed(() => props.jobs.filter((job) => {
    const keyword = search.value.toLowerCase();
    return !keyword || `${job.title} ${job.business_name} ${job.location} ${job.description || ''}`.toLowerCase().includes(keyword);
}));

function updateApplicationForms(jobs) {
    for (const job of jobs) {
        if (!applicationForms[job.id]) {
            applicationForms[job.id] = useForm({ certificate_id: '' });
        }
    }
}

function eligibleCertificates(job) {
    return props.certificates.filter((certificate) => !job.course_id || certificate.course_id === job.course_id);
}

watch(() => props.jobs, updateApplicationForms);

function wage(job) {
    return `Rp${(job.monthly_wage_min / 1000000).toFixed(1).replace('.', ',')}–${(job.monthly_wage_max / 1000000).toFixed(1).replace('.', ',')} juta/bulan`;
}

let jobsPoll;
onMounted(() => {
    jobsPoll = router.poll(5000, { only: ['jobs'], preserveScroll: true });
});
onUnmounted(() => jobsPoll?.destroy());
</script>

<template>
    <Head title="Lowongan UMKM" />
    <AppLayout>
        <section class="page-title-row">
            <div><span class="eyebrow eyebrow-peach">PELUANG KERJA LOKAL</span><h1>Rekomendasi lowongan UMKM</h1><p>Temukan lowongan aktif dari UMKM di sekitar Desa Telukagung.</p></div>
        </section>

        <section class="content-section">
            <div class="catalog-filter">
                <input v-model="search" type="search" placeholder="Cari posisi, UMKM, atau lokasi">
            </div>
            <div v-if="filteredJobs.length" class="job-grid">
                <article v-for="job in filteredJobs" :key="job.id" class="job-card">
                    <img class="job-icon" :src="'/images/job-opportunity.svg'" alt="">
                    <div class="job-card-content">
                        <h3>{{ job.title }}</h3>
                        <p>{{ job.business_name }} · {{ job.location }}</p>
                        <strong>{{ wage(job) }}</strong>
                        <p v-if="job.description" class="muted">{{ job.description }}</p>
                        <template v-if="user?.role === 'jobseeker'">
                            <p v-if="job.already_applied" class="status-pill status-sent">Lamaran terkirim · <Link href="/profile">Lihat status</Link></p>
                            <p v-else-if="!profileComplete" class="muted">Lengkapi profil sebelum melamar. <Link href="/profile">Lengkapi profil</Link></p>
                            <form v-else-if="eligibleCertificates(job).length" class="job-apply-form" @submit.prevent="applicationForms[job.id].post(`/jobs/${job.id}/applications`, { preserveScroll: true })">
                                <label :for="`certificate-${job.id}`">Sertifikat pendukung</label>
                                <select :id="`certificate-${job.id}`" v-model="applicationForms[job.id].certificate_id" required>
                                    <option value="">Pilih sertifikat</option>
                                    <option v-for="certificate in eligibleCertificates(job)" :key="certificate.id" :value="certificate.id">{{ certificate.course?.name || 'Sertifikat' }} · {{ certificate.certificate_code }}</option>
                                </select>
                                <p v-for="error in Object.values(applicationForms[job.id].errors)" :key="error" class="field-error">{{ error }}</p>
                                <button class="button button-primary" :disabled="applicationForms[job.id].processing">Kirim lamaran</button>
                            </form>
                            <p v-else class="muted">Kamu perlu memiliki sertifikat{{ job.course_id ? ' dari pelatihan terkait' : '' }} untuk melamar.</p>
                        </template>
                        <Link v-else-if="!user" class="button button-outline button-small" href="/#account">Masuk untuk melamar</Link>
                        <p v-else class="muted">Lamaran hanya tersedia untuk pencari kerja.</p>
                    </div>
                </article>
            </div>
            <p v-else class="empty-state">Belum ada lowongan aktif untuk saat ini.</p>
        </section>
    </AppLayout>
</template>
