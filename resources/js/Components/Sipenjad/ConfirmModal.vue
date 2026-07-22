<script setup>
import { ref } from 'vue'

const props = defineProps({
    title:   { type: String, default: 'Konfirmasi Hapus' },
    message: { type: String, default: 'Data yang dihapus tidak dapat dikembalikan. Yakin ingin menghapus?' },
    confirmLabel: { type: String, default: 'Hapus' },
    cancelLabel:  { type: String, default: 'Batal' },
    danger: { type: Boolean, default: true },
})
const emit = defineEmits(['confirm', 'cancel'])

const show = ref(false)
const open  = () => { show.value = true }
const close = () => { show.value = false; emit('cancel') }
const confirm = () => { show.value = false; emit('confirm') }

defineExpose({ open, close })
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
            <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40" @click="close" />
                <div class="relative bg-white rounded-2xl shadow-xl max-w-sm w-full p-6">
                    <div class="flex items-start gap-4">
                        <div :class="['w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0', danger ? 'bg-red-100' : 'bg-biru-tint']">
                            <svg class="w-5 h-5" :class="danger ? 'text-bahaya' : 'text-biru-primary'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-semibold font-heading text-abu-teks">{{ title }}</h3>
                            <p class="text-abu-sekunder text-sm mt-1">{{ message }}</p>
                        </div>
                    </div>
                    <div class="flex gap-3 mt-6 justify-end">
                        <button
                            type="button"
                            class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm font-medium hover:bg-biru-tint-2 transition-colors"
                            @click="close"
                        >
                            {{ cancelLabel }}
                        </button>
                        <button
                            type="button"
                            :class="[
                                'px-4 py-2 rounded-lg text-sm font-medium text-white transition-colors',
                                danger ? 'bg-bahaya hover:bg-red-800' : 'bg-biru-primary hover:bg-biru-dark'
                            ]"
                            @click="confirm"
                        >
                            {{ confirmLabel }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
