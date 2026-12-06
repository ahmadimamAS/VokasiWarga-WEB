<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = page.props.auth.user;
</script>

<template>
    <div class="site-shell">
        <header class="topbar">
            <Link href="/" class="brand">
                <span class="brand-mark">▤</span>
                <span>VokasiWarga</span>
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
            <span>VokasiWarga / SDG 1 · Tanpa Kemiskinan</span>
            <span>Data contoh untuk demonstrasi · Telukagung, Indramayu</span>
        </footer>
    </div>
</template>
