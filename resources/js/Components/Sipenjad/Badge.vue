<script setup>
defineProps({
    variant: {
        type: String,
        default: 'default',
        // default | sukses | bahaya | peringatan | biru | abu
    },
    size: { type: String, default: 'md' },
})

const variantClasses = {
    default:   'bg-gray-100 text-gray-700',
    sukses:    'bg-green-100 text-sukses',
    bahaya:    'bg-red-100 text-bahaya',
    peringatan:'bg-orange-100 text-peringatan',
    biru:      'bg-biru-tint text-biru-primary',
    abu:       'bg-gray-100 text-abu-sekunder',
    draft:     'bg-gray-100 text-abu-sekunder',
    tervalidasi: 'bg-biru-tint text-biru-primary',
    terbit:    'bg-green-100 text-sukses',
    bentrok:   'bg-red-100 text-bahaya',
}

const sizeClasses = {
    sm: 'px-1.5 py-0.5 text-[10px]',
    md: 'px-2 py-0.5 text-xs',
    lg: 'px-2.5 py-1 text-sm',
}
</script>

<template>
    <span
        :class="[
            'inline-flex items-center font-medium rounded-full',
            variantClasses[variant] ?? variantClasses.default,
            sizeClasses[size] ?? sizeClasses.md,
        ]"
    >
        <slot />
    </span>
</template>
