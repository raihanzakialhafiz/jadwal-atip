<script setup>
defineProps({
    title:       { type: String, required: true },
    description: { type: String, default: '' },
    back:        { type: String, default: '' },
})
</script>

<template>
    <div class="mb-6 flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-h2 font-heading text-abu-teks">{{ title }}</h1>
            <p v-if="description" class="mt-1 text-abu-sekunder text-sm">{{ description }}</p>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            <slot />
        </div>
    </div>
</template>
