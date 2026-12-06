<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const mode = ref('login');
const selectedRole = ref('jobseeker');
const form = useForm({
    identifier: '',
    password: '',
    remember: false,
    role: 'jobseeker',
    name: '',
    email: '',
    phone: '',
    password_confirmation: '',
    domicile: 'Desa Telukagung, Indramayu',
    primary_skill: '',
    business_name: '',
    business_address: '',
});

function chooseRole(role) {
    selectedRole.value = role;
}

function chooseRegistrationRole(role) {
    form.role = role;
}

function switchToRegister() {
    form.role = selectedRole.value === 'partner' ? 'partner' : 'jobseeker';
    mode.value = 'register';
}

function submit() {
    if (mode.value === 'login') {
        form.role = selectedRole.value;
        form.post('/login');
    } else {
        form.post('/register');
    }
}

</script>

<template>
    <Head title="Belajar gratis, siap kerja lokal" />
    <div class="landing-shell">
        <header class="landing-nav">
            <a class="brand" href="/">
                <span class="brand-mark">▤</span>
                <span>VokasiWarga</span>
            </a>
            <nav>
                <a href="/">Beranda</a>
                <Link href="/courses">Katalog Kelas</Link>
                <Link href="/jobs">Lowongan UMKM</Link>
                <Link href="/news">Berita Desa</Link>
            </nav>
            <a class="button button-outline button-small" href="#account">Masuk</a>
        </header>

        <main>
            <section class="hero">
                <div class="hero-copy">
                    <span class="eyebrow eyebrow-lime">SDG 1 / TANPA KEMISKINAN</span>
                    <h1>Belajar gratis.<br>Siap kerja lokal.</h1>
                    <p>Pelajari keterampilan vokasi, raih sertifikat, dan temukan peluang kerja dari UMKM di sekitarmu.</p>
                    <a class="button button-lime" href="#account">Mulai Belajar Gratis</a>
                    <div class="journey-pills">
                        <span>01 Belajar</span><span>02 Sertifikat</span><span>03 Lamar kerja</span>
                    </div>
                </div>

                <section id="account" class="auth-card">
                    <h2>{{ mode === 'login' ? 'Masuk atau daftar' : form.role === 'partner' ? 'Daftar sebagai Mitra UMKM' : 'Buat akun pencari kerja' }}</h2>
                    <p class="muted">{{ mode === 'login' ? 'Mulai sebagai warga atau mitra usaha.' : 'Isi data untuk mulai belajar gratis.' }}</p>
                    <form @submit.prevent="submit">
                        <template v-if="mode === 'login'">
                            <label for="identifier">Nomor HP atau email</label>
                            <input id="identifier" v-model="form.identifier" autocomplete="username" placeholder="Masukkan nomor HP atau email">
                            <p v-if="form.errors.identifier" class="field-error">{{ form.errors.identifier }}</p>
                            <label for="password">Password</label>
                            <input id="password" v-model="form.password" type="password" autocomplete="current-password" placeholder="Masukkan password">
                            <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>
                            <div class="role-options">
                                <button type="button" :class="{ selected: selectedRole === 'jobseeker' }" @click="chooseRole('jobseeker')">Pencari Kerja</button>
                                <button type="button" :class="{ selected: selectedRole === 'partner' }" @click="chooseRole('partner')">Mitra UMKM</button>
                                <button type="button" :class="{ selected: selectedRole === 'admin' }" @click="chooseRole('admin')">Admin</button>
                            </div>
                            <p class="role-caption">Masuk sebagai: {{ { jobseeker: 'Pencari Kerja', partner: 'Mitra UMKM', admin: 'Admin' }[selectedRole] }}</p>
                            <button class="button button-primary full-width" :disabled="form.processing">
                                {{ form.processing ? 'Memproses…' : 'Masuk ke Dashboard' }}
                            </button>
                            <p class="form-switch">Belum punya akun? <button type="button" @click="switchToRegister">Daftar gratis</button></p>
                        </template>
                        <template v-else>
                            <div class="role-options role-options-register">
                                <button type="button" :class="{ selected: form.role === 'jobseeker' }" @click="chooseRegistrationRole('jobseeker')">Pencari Kerja</button>
                                <button type="button" :class="{ selected: form.role === 'partner' }" @click="chooseRegistrationRole('partner')">Mitra UMKM</button>
                            </div>
                            <label for="name">Nama lengkap</label>
                            <input id="name" v-model="form.name" autocomplete="name" placeholder="Nama sesuai identitas">
                            <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
                            <label for="phone">Nomor HP</label>
                            <input id="phone" v-model="form.phone" autocomplete="tel" placeholder="08xx xxxx xxxx">
                            <p v-if="form.errors.phone" class="field-error">{{ form.errors.phone }}</p>
                            <label for="email">Email <span class="muted">(opsional)</span></label>
                            <input id="email" v-model="form.email" type="email" autocomplete="email" placeholder="nama@email.com">
                            <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
                            <label for="register-password">Password</label>
                            <input id="register-password" v-model="form.password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter">
                            <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>
                            <label for="password-confirmation">Ulangi password</label>
                            <input id="password-confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" placeholder="Ulangi password">
                            <label for="domicile">Domisili</label>
                            <input id="domicile" v-model="form.domicile">
                            <template v-if="form.role === 'partner'">
                                <label for="business-name">Nama UMKM</label>
                                <input id="business-name" v-model="form.business_name" placeholder="Nama usaha">
                                <p v-if="form.errors.business_name" class="field-error">{{ form.errors.business_name }}</p>
                                <label for="business-address">Alamat usaha</label>
                                <input id="business-address" v-model="form.business_address" placeholder="Alamat usaha di sekitar Telukagung">
                                <p v-if="form.errors.business_address" class="field-error">{{ form.errors.business_address }}</p>
                            </template>
                            <template v-else>
                                <label for="skill">Bidang keahlian utama <span class="muted">(opsional)</span></label>
                                <input id="skill" v-model="form.primary_skill" placeholder="Contoh: menyeduh kopi">
                            </template>
                            <button class="button button-primary full-width" :disabled="form.processing">
                                {{ form.processing ? 'Membuat akun…' : 'Daftar & Mulai Belajar' }}
                            </button>
                            <p class="form-switch">Sudah punya akun? <button type="button" @click="mode = 'login'">Masuk</button></p>
                        </template>
                    </form>
                    <p class="fine-print">Data akun digunakan untuk demonstrasi platform VokasiWarga.</p>
                </section>
            </section>

            <section id="about" class="about-section">
                <div class="section-heading">
                    <div>
                        <span class="eyebrow eyebrow-mint">TENTANG VOKASIWARGA</span>
                        <h2>Satu langkah lebih dekat ke dunia kerja.</h2>
                    </div>
                    <p>Gratis untuk belajar. Terhubung dengan usaha lokal.</p>
                </div>
                <div class="step-grid">
                    <article class="step-card"><span class="step-icon mint-icon">▤</span><div><h3>Pilih kelas</h3><p>Temukan keterampilan yang ingin kamu pelajari.</p></div></article>
                    <article class="step-card"><span class="step-icon peach-icon">♙</span><div><h3>Raih sertifikat</h3><p>Pelajari materi singkat lalu jawab kuis.</p></div></article>
                    <article class="step-card"><span class="step-icon blue-icon">⌂</span><div><h3>Lamar ke UMKM</h3><p>Gunakan sertifikat untuk melamar kerja.</p></div></article>
                </div>
            </section>
        </main>
        <footer class="footer"><span>VokasiWarga / SDG 1 · Tanpa Kemiskinan</span><span>Data contoh untuk demonstrasi</span></footer>
    </div>
</template>
