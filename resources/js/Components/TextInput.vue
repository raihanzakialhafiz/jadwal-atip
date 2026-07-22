<script setup>
import { onMounted, ref } from 'vue'

defineProps({
    error: { type: Boolean, default: false },
})

const model = defineModel({ type: String, required: true })
const input = ref(null)

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) input.value.focus()
})

defineExpose({ focus: () => input.value.focus() })
</script>

<template>
    <input
        ref="input"
        v-model="model"
        :class="[
            'w-full rounded-lg border text-sm text-abu-teks placeholder-abu-sekunder/50 transition-colors focus:outline-none focus:ring-2',
            error
                ? 'border-bahaya bg-red-50 focus:border-bahaya focus:ring-bahaya/20'
                : 'border-garis bg-white focus:border-biru-primary focus:ring-biru-primary/20'
        ]"
    />
</template>
