<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({ certificate: Object, jobs: Array });
const form = useForm({ certificate_id: props.certificate.id });

function wage(job) {
    return `Rp${(job.monthly_wage_min / 1000000).toFixed(1).replace('.', ',')}–${(job.monthly_wage_max / 1000000).toFixed(1).replace('.', ',')} juta/bulan`;
}
</script>

<template>
    <Head title="Sertifikat dan lowongan" />
    <AppLayout>
        <section class="page-title-row">
            <div><span class="eyebrow eyebrow-mint">HASIL BELAJAR / PELUANG KERJA</span><h1>Sertifikat belajarmu siap.</h1><p>Gunakan bukti kompetensimu untuk melamar ke UMKM mitra.</p></div>
            <span class="eyebrow eyebrow-mint">✓ LULUS EVALUASI</span>
        </section>
        <div class="certificate-grid">
            <section class="certificate-card">
                <div class="certificate-top"><span class="eyebrow eyebrow-lime">VOKASIWARGA · E-SERTIFIKAT</span><span class="certificate-seal">♙</span></div>
                <h2>E-Sertifikat<br>Kompetensi Dasar</h2>
                <p>Diberikan kepada</p>
                <h3>{{ $page.props.auth.user.name }}</h3>
                <p>{{ certificate.course.name }}</p>
                <div class="certificate-bottom"><strong>ID &nbsp;{{ certificate.certificate_code }}</strong><span>✓ LULUS</span></div>
            </section>
            <section v-for="job in jobs" :key="job.id" class="panel vacancy-panel">
                <span class="eyebrow eyebrow-mint">LOWONGAN TERKAIT</span>
                <h2>{{ job.title }}</h2>
                <h3>{{ job.business_name }}</h3>
                <div class="job-detail-pair">
                    <div><small>JAM KERJA</small><strong>{{ job.working_hours }}</strong></div>
                    <div><small>ESTIMASI UPAH</small><strong>{{ wage(job) }}</strong></div>
                </div>
                <div class="detail-block"><small>TUGAS HARIAN</small><p>{{ job.daily_tasks }}</p></div>
                <div class="detail-block"><small>ALAMAT UMKM</small><p>{{ job.address }}, {{ job.location }}</p></div>
                <form v-if="!job.already_applied" @submit.prevent="form.post(`/jobs/${job.id}/applications`)">
                    <button class="button button-primary full-width" :disabled="form.processing">Lamar Sekarang dengan Sertifikat Ini</button>
                </form>
                <p v-else class="notice notice-success">Kamu sudah mengirim lamaran untuk lowongan ini. Pantau statusnya di profil.</p>
            </section>
            <section v-if="!jobs.length" class="panel empty-state">Belum ada lowongan terkait yang tersedia saat ini.</section>
        </div>
    </AppLayout>
</template>
