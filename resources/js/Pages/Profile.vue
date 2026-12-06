<script setup>
import { onMounted, onUnmounted } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

defineProps({ certificates: Array, applications: Array });
const user = usePage().props.auth.user;
const profileForm = useForm({
    name: user.name || '',
    birth_place: user.birth_place || '',
    date_of_birth: user.date_of_birth ? user.date_of_birth.slice(0, 10) : '',
    domicile: user.domicile || '',
    primary_skill: user.primary_skill || '',
});

const statusLabels = {
    sent: 'Menunggu',
    processing: 'Sedang diproses',
    interview: 'Jadwal Wawancara',
    accepted: 'Diterima',
    rejected: 'Tidak diterima',
};

let applicationPoll;
onMounted(() => {
    applicationPoll = router.poll(5000, { only: ['applications'], preserveScroll: true });
});
onUnmounted(() => applicationPoll?.destroy());
</script>

<template>
    <Head title="Profil dan riwayat" />
    <AppLayout>
        <section class="page-title-row">
            <div><span class="eyebrow eyebrow-mint">AKUN SAYA / AKTIVITAS</span><h1>{{ user.role === 'partner' ? 'Profil usaha' : 'Profil & riwayat aktivitas' }}</h1><p>{{ user.role === 'partner' ? 'Informasi usaha yang terhubung dengan lowongan.' : 'Lihat data profil, sertifikat, dan perkembangan lamaranmu.' }}</p></div>
        </section>
        <div class="profile-top-grid">
            <section class="panel profile-card">
                <h2>{{ user.role === 'partner' ? 'Data Mitra UMKM' : 'Data diri' }}</h2>
                <dl>
                    <div><dt>Nama lengkap</dt><dd>{{ user.name }}</dd></div>
                    <div><dt>Nomor HP</dt><dd>{{ user.phone || '—' }}</dd></div>
                    <div><dt>Email</dt><dd>{{ user.email || '—' }}</dd></div>
                    <template v-if="user.role === 'partner'">
                        <div><dt>Nama UMKM</dt><dd>{{ user.business_name }}</dd></div>
                        <div><dt>Alamat usaha</dt><dd>{{ user.business_address }}</dd></div>
                    </template>
                    <template v-else>
                        <div><dt>Domisili</dt><dd>{{ user.domicile }}</dd></div>
                        <div><dt>Bidang keahlian utama</dt><dd>{{ user.primary_skill || 'Belum diisi' }}</dd></div>
                    </template>
                </dl>
            </section>
            <section v-if="user.role !== 'partner'" class="panel certificate-list">
                <h2>Koleksi e-sertifikat</h2>
                <p class="muted">Sertifikat yang dapat digunakan untuk melamar.</p>
                <article v-for="certificate in certificates" :key="certificate.id" class="certificate-row">
                    <span class="step-icon mint-icon">♙</span>
                    <div><strong>{{ certificate.course?.name || 'Kelas tidak tersedia' }}</strong><p>{{ certificate.certificate_code }} · Lulus</p></div>
                    <Link class="button button-outline button-small" :href="`/certificates/${certificate.id}`">Lihat</Link>
                </article>
                <p v-if="!certificates.length" class="empty-state">Sertifikat yang berhasil diraih akan muncul di sini.</p>
            </section>
        </div>
        <section v-if="user.role === 'jobseeker'" class="content-section">
            <div class="section-heading"><div><h2>Lengkapi profil untuk melamar</h2><p>Nama, tempat dan tanggal lahir, domisili, serta keahlian wajib dilengkapi.</p></div></div>
            <form class="panel partner-job-form" @submit.prevent="profileForm.put('/profile')">
                <label>Nama lengkap<input v-model="profileForm.name" maxlength="120" required></label>
                <div class="form-two-columns">
                    <label>Tempat lahir<input v-model="profileForm.birth_place" maxlength="120" required></label>
                    <label>Tanggal lahir<input v-model="profileForm.date_of_birth" type="date" required></label>
                </div>
                <label>Domisili<input v-model="profileForm.domicile" maxlength="160" required></label>
                <label>Keahlian utama<input v-model="profileForm.primary_skill" maxlength="120" required></label>
                <p v-for="error in Object.values(profileForm.errors)" :key="error" class="field-error">{{ error }}</p>
                <button class="button button-primary" :disabled="profileForm.processing">Simpan profil</button>
            </form>
        </section>
        <section v-if="user.role !== 'partner'" class="content-section">
            <div class="section-heading"><div><h2>Riwayat lamaran kerja</h2><p>Pantau status lamaran ke UMKM.</p></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>UMKM</th><th>POSISI</th><th>TANGGAL</th><th>STATUS</th></tr></thead>
                    <tbody>
                        <tr v-for="application in applications" :key="application.id">
                            <td><strong>{{ application.job_listing?.business_name || 'UMKM tidak tersedia' }}</strong></td>
                            <td>{{ application.job_listing?.title || 'Lowongan tidak tersedia' }}</td>
                            <td>{{ new Date(application.created_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) }}</td>
                            <td><span class="status-pill" :class="`status-${application.status}`">{{ statusLabels[application.status] }}</span></td>
                        </tr>
                        <tr v-if="!applications.length"><td colspan="4" class="empty-state">Lamaran yang kamu kirim akan tercatat di sini.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppLayout>
</template>
