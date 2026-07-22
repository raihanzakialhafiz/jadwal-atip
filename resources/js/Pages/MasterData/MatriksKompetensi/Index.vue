<script setup>
import { ref, computed } from 'vue'
import { useForm, Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import Badge        from '@/Components/Sipenjad/Badge.vue'
import SelectInput  from '@/Components/Sipenjad/SelectInput.vue'

const props = defineProps({
    mataKuliahs:  { type: Array, default: () => [] },
    dosens:       { type: Array, default: () => [] },
    programStudis:{ type: Array, default: () => [] },
    filters: {
        type: Object,
        default: () => ({ program_studi_id: '' })
    },
})

const applyFilter = (ps_id) => {
    router.get(route('matriks-kompetensi.index'), { program_studi_id: ps_id }, {
        preserveScroll: true, preserveState: true, replace: true,
    })
}

// Kelompokkan matkul per prodi
const mataKuliahByProdi = computed(() => {
    const filtered = props.filters.program_studi_id
        ? props.mataKuliahs.filter(m => String(m.program_studi_id) === String(props.filters.program_studi_id))
        : props.mataKuliahs
    return filtered
})

// Tambah / hapus kompetensi
const addForm   = useForm({ dosen_id: '', mata_kuliah_id: '', prioritas: 1 })
const showAddFor = ref(null) // mata_kuliah_id yang sedang ditambah

const openAdd = (mk) => {
    showAddFor.value = mk.id
    addForm.reset()
    addForm.mata_kuliah_id = mk.id
    addForm.prioritas = 1
}

const submitAdd = () => {
    addForm.post(route('matriks-kompetensi.store'), {
        onSuccess: () => { showAddFor.value = null; addForm.reset() },
    })
}

const hapusKompetensi = (dosenId, mkId) => {
    useForm({}).delete(route('matriks-kompetensi.destroy', { dosen: dosenId, mata_kuliah: mkId }))
}

const dosenLabel = (d) => (d.gelar ? d.gelar + ' ' : '') + d.nama

// Dosen yang sudah ditambah untuk satu matkul
const dosenUntukMatkul = (mk) => {
    return mk.dosens ?? []
}
</script>

<template>
    <Head title="Matriks Kompetensi" />
    <AppLayout>
        <template #header>
            <span class="text-abu-teks font-semibold text-sm">Master Data / Matriks Kompetensi</span>
        </template>

        <PageHeader
            title="Matriks Kompetensi"
            description="Tentukan dosen yang boleh mengampu tiap mata kuliah (HC-10). Hanya dosen terdaftar di sini yang bisa ditugaskan engine."
        />

        <!-- Filter Prodi -->
        <div class="flex items-center gap-3 mb-5 flex-wrap">
            <span class="text-xs font-medium text-abu-sekunder">Filter Prodi:</span>
            <button
                type="button"
                :class="[
                    'px-3 py-1.5 rounded-lg text-xs font-medium transition-colors',
                    !filters.program_studi_id
                        ? 'bg-biru-primary text-white'
                        : 'bg-white border border-garis text-abu-teks hover:bg-biru-tint-2'
                ]"
                @click="applyFilter('')"
            >
                Semua Prodi
            </button>
            <button
                v-for="ps in programStudis"
                :key="ps.id"
                type="button"
                :class="[
                    'px-3 py-1.5 rounded-lg text-xs font-medium transition-colors',
                    String(filters.program_studi_id) === String(ps.id)
                        ? 'bg-biru-primary text-white'
                        : 'bg-white border border-garis text-abu-teks hover:bg-biru-tint-2'
                ]"
                @click="applyFilter(ps.id)"
            >
                {{ ps.kode }}
            </button>
        </div>

        <!-- Empty state -->
        <div v-if="mataKuliahByProdi.length === 0" class="bg-white rounded-xl border border-garis py-16 text-center">
            <p class="text-abu-sekunder text-sm">
                {{ filters.program_studi_id ? 'Tidak ada mata kuliah untuk prodi ini.' : 'Belum ada mata kuliah.' }}
            </p>
            <Link :href="route('mata-kuliah.index')" class="mt-3 inline-block text-sm text-biru-primary hover:underline">
                Kelola Mata Kuliah →
            </Link>
        </div>

        <!-- Matkul list -->
        <div v-else class="space-y-4">
            <div
                v-for="mk in mataKuliahByProdi"
                :key="mk.id"
                class="bg-white rounded-xl border border-garis overflow-hidden"
            >
                <!-- Matkul header -->
                <div class="flex items-start justify-between gap-4 px-5 py-3 border-b border-garis bg-biru-tint-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-xs text-biru-dark font-semibold">{{ mk.kode }}</span>
                            <span class="font-semibold text-abu-teks text-sm">{{ mk.nama }}</span>
                            <Badge :variant="mk.tipe === 'TEORI' ? 'biru' : 'abu'">{{ mk.tipe }}</Badge>
                            <span class="text-abu-sekunder text-xs">{{ mk.sks }} SKS</span>
                        </div>
                        <p class="text-abu-sekunder text-xs mt-0.5">
                            {{ mk.program_studi?.kode ?? '—' }} · Tingkat {{ mk.semester_tingkat }}
                            <template v-if="mk.punya_komponen_praktikum"> · Punya komponen praktikum</template>
                        </p>
                    </div>
                    <button
                        type="button"
                        class="flex-shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-biru-primary text-white text-xs font-medium hover:bg-biru-dark transition-colors"
                        @click="openAdd(mk)"
                    >
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Dosen
                    </button>
                </div>

                <!-- Tambah dosen form (inline) -->
                <div v-if="showAddFor === mk.id" class="px-5 py-3 border-b border-garis bg-biru-tint/40">
                    <div class="flex items-end gap-3 flex-wrap">
                        <div class="flex-1 min-w-48">
                            <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Dosen</label>
                            <SelectInput
                                v-model="addForm.dosen_id"
                                :options="dosens"
                                value-key="id"
                                :label-fn="d => dosenLabel(d) + ' (' + (d.program_studi?.kode ?? '—') + ')'"
                                placeholder="— Pilih Dosen —"
                                :searchable="true"
                            />
                        </div>
                        <div class="w-28">
                            <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Prioritas (1=utama)</label>
                            <input v-model.number="addForm.prioritas" type="number" min="1" max="5" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                        <div class="flex gap-2">
                            <button type="button" class="px-3 py-2 rounded-lg bg-biru-primary text-white text-sm hover:bg-biru-dark transition-colors" :disabled="!addForm.dosen_id || addForm.processing" @click="submitAdd">
                                Simpan
                            </button>
                            <button type="button" class="px-3 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showAddFor = null">
                                Batal
                            </button>
                        </div>
                    </div>
                    <p v-if="addForm.errors.dosen_id" class="text-bahaya text-xs mt-1">{{ addForm.errors.dosen_id }}</p>
                </div>

                <!-- Dosen list -->
                <div v-if="dosenUntukMatkul(mk).length === 0" class="px-5 py-4 text-abu-sekunder text-xs italic">
                    Belum ada dosen terdaftar. Tambahkan dosen yang boleh mengampu mata kuliah ini.
                </div>
                <div v-else class="divide-y divide-garis">
                    <div
                        v-for="d in dosenUntukMatkul(mk)"
                        :key="d.id"
                        class="flex items-center justify-between px-5 py-2.5 hover:bg-biru-tint-2 transition-colors"
                    >
                        <div class="flex items-center gap-3">
                            <div class="w-7 h-7 rounded-full bg-biru-tint flex items-center justify-center flex-shrink-0">
                                <span class="text-biru-primary font-semibold text-xs">{{ d.nama?.charAt(0) }}</span>
                            </div>
                            <div>
                                <p class="text-abu-teks text-sm font-medium">{{ dosenLabel(d) }}</p>
                                <p class="text-abu-sekunder text-xs">{{ d.program_studi?.kode ?? '—' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span v-if="d.pivot?.prioritas" class="text-[10px] px-2 py-0.5 rounded-full bg-biru-tint text-biru-dark font-medium">
                                Prioritas {{ d.pivot.prioritas }}
                            </span>
                            <button
                                type="button"
                                class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors"
                                title="Hapus kompetensi"
                                @click="hapusKompetensi(d.id, mk.id)"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
