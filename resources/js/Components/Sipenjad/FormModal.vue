<script setup>
defineProps({
    show:  { type: Boolean, default: false },
    title: { type: String, default: 'Form' },
    maxWidth: { type: String, default: 'lg' },
})
const emit = defineEmits(['close'])

const widthClasses = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-xl',
    '2xl': 'max-w-2xl',
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto">
                <div class="absolute inset-0 bg-black/40" @click="emit('close')" />
                <div :class="['relative bg-white rounded-2xl shadow-xl w-full my-4', widthClasses[maxWidth] ?? 'max-w-lg']">
                    <!-- Header -->
                    <div class="flex items-center justify-between px-6 py-4 border-b border-garis">
                        <h2 class="text-h3 font-heading text-abu-teks">{{ title }}</h2>
                        <button type="button" class="text-abu-sekunder hover:text-abu-teks p-1 rounded-lg hover:bg-biru-tint-2 transition-colors" @click="emit('close')">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Body -->
                    <div class="px-6 py-5">
                        <slot />
                    </div>

                    <!-- Footer -->
                    <div v-if="$slots.footer" class="px-6 py-4 border-t border-garis flex justify-end gap-3">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
