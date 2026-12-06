<script setup>
defineProps({
    identifier: { type: String, required: true },
    title: { type: String, required: true },
    format: { type: String, default: '' },
    status: { type: String, default: '' },
    expanded: { type: Boolean, default: false },
    dirty: { type: Boolean, default: false },
});

defineEmits(['toggle']);
</script>

<template>
    <article class="material-accordion-card">
        <button
            type="button"
            class="material-accordion-toggle"
            :aria-expanded="expanded"
            @click="$emit('toggle')"
        >
            <span class="material-accordion-identifier">{{ identifier }}</span>
            <strong class="material-accordion-title">{{ title }}</strong>
            <span v-if="format" class="material-accordion-format">{{ format }}</span>
            <span v-if="status" class="material-accordion-status" :class="{ 'is-dirty': dirty }">{{ status }}</span>
            <span class="material-accordion-chevron" :class="{ 'is-expanded': expanded }" aria-hidden="true"></span>
        </button>
        <Transition name="material-accordion-content">
            <div v-if="expanded" class="material-accordion-content">
                <div class="material-accordion-content-inner">
                    <slot />
                </div>
            </div>
        </Transition>
    </article>
</template>
