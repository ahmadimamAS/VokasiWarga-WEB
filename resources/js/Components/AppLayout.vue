<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = page.props.auth.user;
const logoSrc = '/images/vokasiwarga-logo.png';
const isWorkspace = computed(() => (
    user?.role === 'admin' && page.component === 'Admin'
) || (
    user?.role === 'partner' && ['PartnerDashboard', 'Profile'].includes(page.component)
));
const sidebarOpen = ref(false);
const pendingApplications = computed(() => (page.props.applications || []).filter((application) => application.status === 'sent').length);
const workspaceLinks = computed(() => user?.role === 'partner' && page.component === 'Profile'
    ? [
        { label: 'Dashboard Mitra', href: '/partner', icon: 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z' },
        { label: 'Profil Usaha', href: '/profile', icon: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8' },
    ]
    : user?.role === 'admin'
    ? [
        { label: 'Ringkasan', href: '#overview', icon: 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z' },
        { label: 'Pengguna', href: '#users', icon: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75' },
        { label: 'Berita desa', href: '#news', icon: 'M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h5' },
        { label: 'Kelas & materi', href: '#courses', icon: 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20 M8 7h8' },
        { label: 'Pengaturan kuis', href: '#quiz-settings', icon: 'M12 3v2 M12 19v2 M3 12h2 M19 12h2 M5.64 5.64l1.42 1.42 M16.94 16.94l1.42 1.42 M18.36 5.64l-1.42 1.42 M7.06 16.94l-1.42 1.42 M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0' },
        { label: 'Lowongan kerja', href: '#jobs', icon: 'M3 7h18v13H3z M8 7V4h8v3 M3 12h18 M10 12v2h4v-2' },
        { label: 'Lamaran masuk', href: '#applications', icon: 'M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h4' },
    ]
    : [
        { label: 'Ringkasan', href: '#overview', icon: 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z' },
        { label: 'Kelas pelatihan', href: '#courses', icon: 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20 M8 7h8' },
        { label: 'Buat lowongan', href: '#create-job', icon: 'M12 5v14 M5 12h14 M3 3h18v18H3z' },
        { label: 'Lowongan usaha', href: '#jobs', icon: 'M3 7h18v13H3z M8 7V4h8v3 M3 12h18 M10 12v2h4v-2' },
        { label: 'Kelola pelamar', href: '#applications', icon: 'M4 4h16v16H4z M8 8h8 M8 12h8 M8 16h4' },
        { label: 'Profil usaha', href: '/profile', icon: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8' },
    ]);

function closeSidebar() {
    sidebarOpen.value = false;
}
</script>

<template>
    <div v-if="isWorkspace" class="workspace-shell" :class="`workspace-${user.role}`">
        <button v-if="sidebarOpen" class="workspace-backdrop" type="button" aria-label="Tutup menu" @click="closeSidebar"></button>
        <aside class="workspace-sidebar" :class="{ 'is-open': sidebarOpen }">
            <Link href="/" class="workspace-brand" @click="closeSidebar">
                <img class="workspace-brand-logo" :src="logoSrc" alt="VokasiWarga">
                <small>Workspace</small>
            </Link>

            <p class="workspace-nav-label">MENU UTAMA</p>
            <nav class="workspace-nav" aria-label="Navigasi dashboard">
                <a v-for="(item, index) in workspaceLinks" :key="item.href" :href="item.href" :class="{ 'is-current': page.component === 'Profile' ? item.href === '/profile' : index === 0 }" @click="closeSidebar">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path :d="item.icon" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <span>{{ item.label }}</span>
                </a>
            </nav>

            <p class="workspace-nav-label workspace-nav-secondary-label">JELAJAHI PLATFORM</p>
            <nav class="workspace-nav workspace-nav-secondary" aria-label="Halaman platform">
                <Link href="/courses" @click="closeSidebar"><span class="workspace-nav-dot"></span>Katalog kelas</Link>
                <Link href="/jobs" @click="closeSidebar"><span class="workspace-nav-dot"></span>Lowongan UMKM</Link>
                <Link href="/news" @click="closeSidebar"><span class="workspace-nav-dot"></span>Berita desa</Link>
            </nav>

            <div class="workspace-sidebar-footer">
                <span class="workspace-status-dot"></span>
                <span><strong>Akun aktif</strong><small>VokasiWarga</small></span>
            </div>
        </aside>

        <div class="workspace-main">
            <header class="workspace-topbar">
                <button class="workspace-menu-toggle" type="button" :aria-expanded="sidebarOpen" aria-label="Buka navigasi" @click="sidebarOpen = !sidebarOpen">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
                </button>
                <div class="workspace-breadcrumb"><span>VokasiWarga</span><span aria-hidden="true">/</span><strong>{{ user.role === 'admin' ? 'Administrator' : 'Mitra UMKM' }}</strong></div>
                <div class="workspace-topbar-actions">
                    <a class="workspace-notification" :href="page.component === 'Profile' ? '/partner#applications' : '#applications'" aria-label="Lihat lamaran masuk">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        <span v-if="pendingApplications" class="workspace-notification-count">{{ pendingApplications > 9 ? '9+' : pendingApplications }}</span>
                    </a>
                    <span class="workspace-topbar-divider"></span>
                    <div class="workspace-profile">
                        <span class="workspace-avatar">{{ user.name?.slice(0, 1).toUpperCase() }}</span>
                        <span class="workspace-profile-copy"><strong>{{ user.name }}</strong><small>{{ user.role === 'admin' ? 'Administrator' : 'Mitra UMKM' }}</small></span>
                    </div>
                    <Link href="/logout" method="post" as="button" class="workspace-logout">Keluar</Link>
                </div>
            </header>

            <div v-if="page.props.flash.success" class="notice notice-success" role="status">{{ page.props.flash.success }}</div>
            <div v-if="page.props.flash.error" class="notice notice-error" role="alert">{{ page.props.flash.error }}</div>
            <main class="page-content workspace-content"><slot /></main>
            <footer class="footer workspace-footer">
                <span class="footer-brand"><span class="footer-logo-surface"><img :src="logoSrc" alt="VokasiWarga"></span><span>Ruang {{ user.role === 'admin' ? 'Administrator' : 'Mitra UMKM' }}</span></span>
                <span>Telukagung, Indramayu</span>
            </footer>
        </div>
    </div>

    <div v-else class="site-shell">
        <header class="topbar">
            <Link href="/" class="brand">
                <img class="brand-logo" :src="logoSrc" alt="VokasiWarga">
            </Link>
            <nav class="main-nav" aria-label="Navigasi utama">
                <Link v-if="!user" href="/">Beranda</Link>
                <template v-if="user?.role === 'jobseeker'">
                    <Link href="/dashboard">Dashboard</Link>
                </template>
                <template v-else-if="user?.role === 'partner'">
                    <Link href="/partner">Dashboard Mitra</Link>
                    <Link href="/profile">Profil Usaha</Link>
                </template>
                <Link v-else-if="user?.role === 'admin'" href="/admin">Panel Admin</Link>
                <Link href="/courses">Katalog Kelas</Link>
                <Link href="/jobs">Lowongan UMKM</Link>
                <Link href="/news">Berita Desa</Link>
                <Link v-if="user?.role === 'jobseeker'" href="/profile">Profil</Link>
            </nav>
            <div class="user-menu">
                <span v-if="user" class="user-pill">{{ user.name }}</span>
                <Link v-if="!user" class="admin-shortcut" href="/#account">Masuk</Link>
                <Link v-if="user" href="/logout" method="post" as="button" class="text-button">Keluar</Link>
            </div>
        </header>

        <div v-if="page.props.flash.success" class="notice notice-success" role="status">
            {{ page.props.flash.success }}
        </div>
        <div v-if="page.props.flash.error" class="notice notice-error" role="alert">
            {{ page.props.flash.error }}
        </div>

        <main class="page-content">
            <slot />
        </main>

        <footer class="footer">
            <span class="footer-brand"><span class="footer-logo-surface"><img :src="logoSrc" alt="VokasiWarga"></span><span>/ SDG 1 · Tanpa Kemiskinan</span></span>
            <span>Data contoh untuk demonstrasi · Telukagung, Indramayu</span>
        </footer>
    </div>
</template>
