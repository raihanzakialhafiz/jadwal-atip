<script setup>
import { ref, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import FormModal from './FormModal.vue'

const props = defineProps({
    show:               { type: Boolean, default: false },
    dosen:              { type: Object,  default: null },       // { id, nama, gelar }
    assignments:        { type: Array,   default: () => [] },   // existing: [{id, kode, nama, pivot:{prioritas}}]
    mataKuliahOptions:  { type: Array,   default: () => [] },   // semua pilihan MK
})

const emit = defineEmits(['close'])

// ── Add form ──────────────────────────────────────────────────
const addForm = useForm({ dosen_id: '', mata_kuliah_id: '', prioritas: 1 })
const showAdd = ref(false)

const openAdd = () => {
    showAdd.value = true
    addForm.reset()
    addForm.dosen_id = props.dosen?.id ?? ''
    addForm.prioritas = 1
}

const submitAdd = () => {
    addForm.dosen_id = props.dosen?.id
    addForm.post(route('matriks-kompetensi.store'), {
        preserveScroll: true,
        onSuccess: () => { showAdd.value = false; addForm.reset() },
    })
}

// ── Remove ────────────────────────────────────────────────────
const removeForm = useForm({})
const hapus = (mkId) => {
    removeForm.delete(route('matriks-kompetensi.destroy', {
        dosen: props.dosen?.id,
        mata_kuliah: mkId,
    }), { preserveScroll: true })
}

// ── Filtered options (exclude already assigned) ───────────────
const assignedIds = computed(() => (props.assignments ?? []).map(m => m.id))
const availableOptions = computed(() =>
    (props.mataKuliahOptions ?? []).filter(m => !assignedIds.value.includes(m.id))
)

const dosenLabel = computed(() => {
    if (!props.dosen) return ''
    return (props.dosen.gelar ? props.dosen.gelar + ' ' : '') + props.dosen.nama
})
</script>

<template>
    <FormModal
        :show="show"
        :title="`Kompetensi: ${dosenLabel}`"
        max-width="lg"
        @close="$emit('close')"
    >
        <!-- Header info -->
        <div class="flex items-center justify-between mb-4">
            <p class="text-xs text-abu-sekunder">
                Daftar mata kuliah yang boleh diampu oleh dosen ini.
                Satu dosen bisa mengampu lebih dari 1 mata kuliah.
            </p>
            <button
                v-if="!showAdd && availableOptions.length > 0"
                type="button"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-biru-primary text-white text-xs font-medium hover:bg-biru-dark transition-colors flex-shrink-0"
                @click="openAdd"
            >
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Mata Kuliah
            </button>
        </div>

        <!-- Add form inline -->
        <div v-if="showAdd" class="mb-4 p-3 rounded-lg bg-biru-tint/40 border border-biru-primary/20">
            <p class="text-xs font-medium text-biru-dark mb-3">Tambah Mata Kuliah</p>
            <div class="flex items-end gap-3 flex-wrap">
                <div class="flex-1 min-w-48">
                    <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Mata Kuliah</label>
                    <select
                        v-model="addForm.mata_kuliah_id"
                        class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary"
                        :class="{ 'border-bahaya': addForm.errors.mata_kuliah_id }"
                    >
                        <option value="">— Pilih Mata Kuliah —</option>
                        <option v-for="mk in availableOptions" :key="mk.id" :value="mk.id">
                            {{ mk.kode }} — {{ mk.nama }} ({{ mk.sks }} SKS)
                        </option>
                    </select>
                    <p v-if="addForm.errors.mata_kuliah_id" class="text-bahaya text-xs mt-1">
                        {{ addForm.errors.mata_kuliah_id }}
                    </p>
                </div>
                <div class="w-32">
                    <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Prioritas (1 = utama)</label>
                    <input
                        v-model.number="addForm.prioritas"
                        type="number" min="1" max="5"
                        class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary"
                    />
                </div>
                <div class="flex gap-2">
                    <button
                        type="button"
                        class="px-3 py-2 rounded-lg bg-biru-primary text-white text-sm hover:bg-biru-dark transition-colors disabled:opacity-60"
                        :disabled="!addForm.mata_kuliah_id || addForm.processing"
                        @click="submitAdd"
                    >
                        Simpan
                    </button>
                    <button
                        type="button"
                        class="px-3 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors"
                        @click="showAdd = false"
                    >
                        Batal
                    </button>
                </div>
            </div>
        </div>

        <!-- Assigned matakuliahs list -->
        <div v-if="!assignments || assignments.length === 0" class="py-8 text-center">
            <svg class="w-10 h-10 mx-auto text-abu-sekunder/30 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <p class="text-abu-sekunder text-sm">Belum ada mata kuliah yang ditugaskan.</p>
            <p class="text-abu-sekunder text-xs mt-1">Klik "Tambah Mata Kuliah" untuk memulai.</p>
        </div>

        <div v-else class="divide-y divide-garis rounded-lg border border-garis overflow-hidden">
            <div
                v-for="mk in assignments"
                :key="mk.id"
                class="flex items-center justify-between px-4 py-3 bg-white hover:bg-biru-tint-2 transition-colors"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-biru-tint flex items-center justify-center flex-shrink-0">
                        <span class="text-biru-primary font-mono text-[10px] font-bold">{{ mk.kode?.slice(0,3) }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-abu-teks text-sm font-medium truncate">{{ mk.nama }}</p>
                        <p class="text-abu-sekunder text-xs">{{ mk.kode }} · {{ mk.sks ?? '?' }} SKS
                            <span v-if="mk.program_studi">· {{ mk.program_studi.kode }}</span>
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-shrink-0 ml-3">
                    <span
                        v-if="mk.pivot?.prioritas"
                        class="text-[10px] px-2 py-0.5 rounded-full bg-biru-tint text-biru-dark font-medium"
                    >
                        P{{ mk.pivot.prioritas }}
                    </span>
                    <button
                        type="button"
                        class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors"
                        title="Hapus dari kompetensi"
                        :disabled="removeForm.processing"
                        @click="hapus(mk.id)"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <template #footer>
            <p class="text-xs text-abu-sekunder flex-1">
                {{ assignments?.length ?? 0 }} mata kuliah terdaftar
            </p>
            <button
                type="button"
                class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors"
                @click="$emit('close')"
            >
                Tutup
            </button>
        </template>
    </FormModal>
</template>
