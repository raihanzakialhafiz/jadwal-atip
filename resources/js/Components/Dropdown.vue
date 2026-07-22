<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'

const props = defineProps({
    align: { type: String, default: 'right' },
    width: { type: String, default: '48' },
})

const open = ref(false)

const widthClass = computed(() => ({
    '40': 'w-40',
    '48': 'w-48',
    '56': 'w-56',
    '64': 'w-64',
}[props.width] ?? 'w-48'))

const alignClass = computed(() => {
    if (props.align === 'left')  return 'origin-top-left start-0'
    if (props.align === 'right') return 'origin-top-right end-0'
    return 'origin-top'
})

const closeOnEscape = (e) => { if (open.value && e.key === 'Escape') open.value = false }
onMounted(()   => document.addEventListener('keydown', closeOnEscape))
onUnmounted(() => document.removeEventListener('keydown', closeOnEscape))
</script>

<template>
    <div class="relative">
        <!-- Trigger -->
        <div @click="open = !open">
            <slot name="trigger" />
        </div>

        <!-- Overlay -->
        <div v-show="open" class="fixed inset-0 z-40" @click="open = false" />

        <!-- Panel -->
        <Transition
            enter-active-class="transition ease-out duration-150"
            enter-from-class="opacity-0 scale-95 -translate-y-1"
            enter-to-class="opacity-100 scale-100 translate-y-0"
            leave-active-class="transition ease-in duration-100"
            leave-from-class="opacity-100 scale-100 translate-y-0"
            leave-to-class="opacity-0 scale-95 -translate-y-1"
        >
            <div
                v-show="open"
                class="absolute z-50 mt-2 rounded-xl border border-garis bg-white shadow-lg ring-1 ring-black/5 py-1"
                :class="[widthClass, alignClass]"
                style="display: none"
                @click="open = false"
            >
                <slot name="content" />
            </div>
        </Transition>
    </div>
</template>
