<script setup>
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue'

const props = defineProps({
    options:     { type: Array,    default: () => [] },
    valueKey:    { type: String,   default: 'id' },
    labelKey:    { type: String,   default: 'nama' },
    labelFn:     { type: Function, default: null },
    placeholder: { type: String,   default: '— Pilih —' },
    error:       { type: Boolean,  default: false },
    disabled:    { type: Boolean,  default: false },
    searchable:  { type: Boolean,  default: false },
})

const model = defineModel()

const open        = ref(false)
const focusedIdx  = ref(-1)
const query       = ref('')
const triggerRef  = ref(null)
const listRef     = ref(null)
const panelStyle  = ref({})
const above       = ref(false)

// ── Helpers ───────────────────────────────────────────────────────────
const getVal = (opt) =>
    opt !== null && typeof opt === 'object' ? opt[props.valueKey] : opt

const getLbl = (opt) => {
    if (props.labelFn) return props.labelFn(opt)
    if (opt !== null && typeof opt === 'object') return String(opt[props.labelKey] ?? opt[Object.keys(opt)[1]] ?? '')
    return String(opt ?? '')
}

// ── Filtered ──────────────────────────────────────────────────────────
const filtered = computed(() => {
    if (!props.searchable || !query.value.trim()) return props.options
    const q = query.value.toLowerCase()
    return props.options.filter(o => getLbl(o).toLowerCase().includes(q))
})

// ── Selected ──────────────────────────────────────────────────────────
const selectedOpt   = computed(() => props.options.find(o => getVal(o) === model.value) ?? null)
const selectedLabel = computed(() => selectedOpt.value ? getLbl(selectedOpt.value) : null)

// ── Panel positioning (Teleport + fixed = overflow-proof) ─────────────
const reposition = () => {
    if (!triggerRef.value) return
    const rect  = triggerRef.value.getBoundingClientRect()
    const vh    = window.innerHeight
    const gap   = 4
    const listH = Math.min(filtered.value.length * 44 + 16, 240)
    const below = vh - rect.bottom - gap
    const up    = rect.top - gap

    if (below >= listH || below >= up) {
        above.value    = false
        panelStyle.value = { top: (rect.bottom + gap) + 'px', left: rect.left + 'px', width: rect.width + 'px' }
    } else {
        above.value    = true
        panelStyle.value = { bottom: (vh - rect.top + gap) + 'px', left: rect.left + 'px', width: rect.width + 'px' }
    }
}

// ── Open / close ──────────────────────────────────────────────────────
const doOpen = async () => {
    if (props.disabled) return
    open.value  = true
    query.value = ''
    focusedIdx.value = filtered.value.findIndex(o => getVal(o) === model.value)
    await nextTick()
    reposition()
    scrollTo(focusedIdx.value)
}

const doClose = () => { open.value = false; query.value = ''; focusedIdx.value = -1 }
const toggle  = () => open.value ? doClose() : doOpen()

// ── Pick option ───────────────────────────────────────────────────────
const pick = (opt) => { model.value = getVal(opt); doClose() }

// ── Keyboard navigation ───────────────────────────────────────────────
const scrollTo = (idx) => {
    nextTick(() => {
        if (!listRef.value || idx < 0) return
        listRef.value.querySelectorAll('[data-opt]')[idx]?.scrollIntoView({ block: 'nearest' })
    })
}

const handleKey = (e) => {
    if (!open.value) {
        if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(e.key)) { e.preventDefault(); doOpen() }
        return
    }
    switch (e.key) {
        case 'Escape':    e.preventDefault(); doClose(); break
        case 'ArrowDown': e.preventDefault(); focusedIdx.value = Math.min(focusedIdx.value + 1, filtered.value.length - 1); scrollTo(focusedIdx.value); break
        case 'ArrowUp':   e.preventDefault(); focusedIdx.value = Math.max(focusedIdx.value - 1, 0); scrollTo(focusedIdx.value); break
        case 'Enter':     e.preventDefault(); if (focusedIdx.value >= 0) pick(filtered.value[focusedIdx.value]); break
        case 'Tab':       doClose(); break
    }
}

// ── Reposition on scroll / resize ────────────────────────────────────
const onEnv = () => { if (open.value) reposition() }
onMounted(()   => { window.addEventListener('resize', onEnv); window.addEventListener('scroll', onEnv, true) })
onUnmounted(() => { window.removeEventListener('resize', onEnv); window.removeEventListener('scroll', onEnv, true) })
</script>

<template>
    <div class="relative" @keydown="handleKey">

        <!-- ── Trigger button ─────────────────────────────────────────── -->
        <button
            ref="triggerRef"
            type="button"
            :disabled="disabled"
            :class="[
                'w-full min-h-[42px] flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg border text-sm text-left transition-colors select-none focus:outline-none',
                disabled
                    ? 'opacity-50 cursor-not-allowed bg-gray-50 border-garis text-abu-sekunder'
                    : error
                    ? 'border-bahaya bg-red-50 text-abu-teks focus:ring-2 focus:ring-bahaya/20'
                    : open
                    ? 'border-biru-primary bg-white ring-2 ring-biru-primary/20'
                    : 'border-garis bg-white text-abu-teks hover:border-biru-300 focus:border-biru-primary focus:ring-2 focus:ring-biru-primary/20',
            ]"
            @click.prevent="toggle"
        >
            <span class="truncate leading-normal" :class="selectedLabel ? 'text-abu-teks' : 'text-abu-sekunder/55'">
                {{ selectedLabel ?? placeholder }}
            </span>
            <svg
                class="w-4 h-4 text-abu-sekunder/60 flex-shrink-0 transition-transform duration-200"
                :class="{ 'rotate-180': open }"
                fill="none" stroke="currentColor" viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <!-- ── Dropdown panel via Teleport (never clipped by overflow) ── -->
        <Teleport to="body">
            <!-- Overlay to catch outside clicks / taps -->
            <div v-if="open" class="fixed inset-0 z-[9998]" @click="doClose" @touchstart.passive="doClose" />

            <Transition
                enter-active-class="transition ease-out duration-150"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition ease-in duration-100"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="open"
                    class="fixed z-[9999] rounded-xl border border-garis bg-white shadow-xl overflow-hidden"
                    :style="panelStyle"
                    :class="above ? 'origin-bottom' : 'origin-top'"
                >
                    <!-- Search bar -->
                    <div v-if="searchable" class="px-2 pt-2 pb-1.5 border-b border-garis">
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-abu-sekunder/50"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input
                                v-model="query"
                                type="text"
                                class="w-full pl-8 pr-3 py-1.5 text-sm rounded-lg border border-garis focus:outline-none focus:border-biru-primary"
                                placeholder="Cari..."
                                @click.stop
                            />
                        </div>
                    </div>

                    <!-- Options list -->
                    <div ref="listRef" class="overflow-y-auto max-h-60 py-1">
                        <p v-if="filtered.length === 0" class="px-4 py-5 text-center text-sm text-abu-sekunder/60">
                            Tidak ada pilihan
                        </p>

                        <button
                            v-for="(opt, idx) in filtered"
                            :key="getVal(opt) ?? idx"
                            data-opt
                            type="button"
                            :class="[
                                'w-full min-h-[42px] flex items-center justify-between gap-2 px-3 py-2.5 text-sm text-left transition-colors',
                                idx === focusedIdx ? 'bg-biru-tint' : 'hover:bg-biru-tint-2 active:bg-biru-tint',
                                getVal(opt) === model ? 'text-biru-primary font-semibold' : 'text-abu-teks',
                            ]"
                            @click="pick(opt)"
                            @mouseenter="focusedIdx = idx"
                        >
                            <span class="truncate leading-snug">{{ getLbl(opt) }}</span>
                            <svg
                                v-if="getVal(opt) === model"
                                class="w-4 h-4 text-biru-primary flex-shrink-0"
                                fill="currentColor" viewBox="0 0 20 20"
                            >
                                <path fill-rule="evenodd"
                                    d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                    clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
