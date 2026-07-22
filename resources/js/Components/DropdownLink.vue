<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
    href:   { type: String, required: true },
    method: { type: String, default: 'get' },
    as:     { type: String, default: 'a' },
})
</script>

<template>
    <Link
        :href="href"
        :method="method"
        :as="as"
        class="flex w-full items-center gap-2.5 px-3 py-2 text-sm text-abu-teks rounded-lg transition-colors hover:bg-biru-tint hover:text-biru-primary focus:outline-none focus:bg-biru-tint"
    >
        <slot />
    </Link>
</template>
