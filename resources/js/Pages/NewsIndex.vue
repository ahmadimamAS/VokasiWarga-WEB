<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

defineProps({ news: Array });

function formatDate(value) {
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(value));
}
</script>

<template>
    <Head title="Berita Desa" />
    <AppLayout>
        <section class="page-title-row">
            <div><span class="eyebrow eyebrow-mint">INFORMASI DESA</span><h1>Berita terkini desa</h1><p>Informasi terbaru yang diterbitkan dari Desa Telukagung.</p></div>
        </section>

        <section class="content-section">
            <div v-if="news.length" class="news-grid">
                <article v-for="article in news" :key="article.id" class="news-card">
                    <img v-if="article.image_url" class="news-card-image" :src="article.image_url" :alt="`Gambar berita: ${article.title}`">
                    <div class="news-card-meta">
                        <span class="eyebrow eyebrow-mint">DESA TELUKAGUNG</span>
                        <time :datetime="article.published_at">{{ formatDate(article.published_at) }}</time>
                    </div>
                    <h3>{{ article.title }}</h3>
                    <p>{{ article.excerpt }}</p>
                    <Link class="text-link" :href="`/news/${article.slug}`">Baca berita →</Link>
                </article>
            </div>
            <p v-else class="empty-state">Belum ada berita desa yang diterbitkan.</p>
        </section>
    </AppLayout>
</template>
