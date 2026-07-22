<script setup>
defineProps({
    for:      { type: String },
    value:    { type: String },
    required: { type: Boolean, default: false },
})
</script>

<template>
    <label
        class="block text-xs font-semibold text-abu-sekunder uppercase tracking-wide mb-2"
    >
        <slot>{{ value }}</slot>
        <span v-if="required" class="text-bahaya ml-0.5">*</span>
    </label>
</template>
