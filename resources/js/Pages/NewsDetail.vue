<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

defineProps({ article: Object });
const user = usePage().props.auth.user;

function formatDate(value) {
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' }).format(new Date(value));
}

function backUrl() {
    if (!user) return '/';

    return user.role === 'admin' ? '/admin' : user.role === 'partner' ? '/partner' : '/dashboard#news';
}
</script>

<template>
    <Head :title="`${article.title} — Berita VokasiWarga`" />
    <AppLayout>
        <article class="panel news-detail">
            <Link :href="backUrl()" class="text-link">← Kembali</Link>
            <div class="news-card-meta">
                <span class="eyebrow" :class="article.scope === 'desa' ? 'eyebrow-mint' : 'eyebrow-peach'">{{ article.scope === 'desa' ? 'DESA TELUKAGUNG' : 'WILAYAH SEKITAR' }}</span>
                <time :datetime="article.published_at">{{ formatDate(article.published_at) }}</time>
            </div>
            <h1>{{ article.title }}</h1>
            <img v-if="article.image_url" class="news-detail-image" :src="article.image_url" :alt="`Gambar berita: ${article.title}`">
            <p class="news-detail-excerpt">{{ article.excerpt }}</p>
            <div class="news-detail-body">{{ article.body }}</div>
            <div class="news-source">
                <span>Sumber: {{ article.source_name }}</span>
                <a v-if="article.source_url" :href="article.source_url" target="_blank" rel="noopener noreferrer">Kunjungi sumber ↗</a>
            </div>
        </article>
    </AppLayout>
</template>
