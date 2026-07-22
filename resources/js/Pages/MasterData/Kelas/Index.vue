<script setup>
import { ref, computed } from 'vue'
import { useForm, Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import DataTable from '@/Components/Sipenjad/DataTable.vue'
import FormModal from '@/Components/Sipenjad/FormModal.vue'
import ConfirmModal from '@/Components/Sipenjad/ConfirmModal.vue'
import SelectInput  from '@/Components/Sipenjad/SelectInput.vue'

const props = defineProps({
    kelass:       { type: Array, default: () => [] },
    programStudis:{ type: Array, default: () => [] },
    bloks:        { type: Array, default: () => [] },
})

const columns = [
    { key: 'kode',    label: 'Kode Kelas', mono: true },
    { key: 'prodi',   label: 'Prodi' },
    { key: 'tingkat', label: 'Tingkat', align: 'center' },
    { key: 'paralel', label: 'Paralel', align: 'center' },
    { key: 'blok',    label: 'Blok', align: 'center' },
    { key: 'jumlah_mahasiswa', label: 'Mahasiswa', align: 'center' },
]

const showForm = ref(false)
const editId   = ref(null)
const form     = useForm({ program_studi_id: '', blok_id: '', tingkat: 1, paralel: 'A', kode: '', jumlah_mahasiswa: 30 })

const openCreate = () => {
    editId.value = null; form.reset()
    form.tingkat = 1; form.paralel = 'A'; form.jumlah_mahasiswa = 30
    showForm.value = true
}
const openEdit = (row) => {
    editId.value = row.id
    Object.assign(form, {
        program_studi_id: row.program_studi_id,
        blok_id: row.blok_id,
        tingkat: row.tingkat,
        paralel: row.paralel,
        kode: row.kode,
        jumlah_mahasiswa: row.jumlah_mahasiswa,
    })
    showForm.value = true
}
const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value ? form.put(route('kelas.update', editId.value), opts) : form.post(route('kelas.store'), opts)
}

const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => { useForm({}).delete(route('kelas.destroy', deleteTarget.value.id)); deleteTarget.value = null }

// Auto-generate kode from tingkat + paralel
import { watch } from 'vue'
watch([() => form.tingkat, () => form.paralel], () => {
    if (!editId.value) form.kode = form.tingkat + form.paralel
})

// ── DUPLIKASI CEPAT ────────────────────────────────────────────
const showDuplikasi  = ref(false)
const dupTarget      = ref(null)
const tingkatOptions = [1, 2, 3, 4, 5, 6, 7, 8]
const selectedTingkat = ref([])

const openDuplikasi = (row) => {
    dupTarget.value = row
    // Pre-select semua tingkat kecuali tingkat sumber
    selectedTingkat.value = tingkatOptions.filter(t => t !== row.tingkat)
    showDuplikasi.value = true
}

const toggleTingkat = (t) => {
    const idx = selectedTingkat.value.indexOf(t)
    idx >= 0 ? selectedTingkat.value.splice(idx, 1) : selectedTingkat.value.push(t)
}

const dupForm = useForm({ source_id: null, tingkats: [] })

const submitDuplikasi = () => {
    dupForm.source_id = dupTarget.value.id
    dupForm.tingkats  = [...selectedTingkat.value].sort()
    dupForm.post(route('kelas.duplikasi'), {
        onSuccess: () => { showDuplikasi.value = false; dupTarget.value = null },
        preserveScroll: true,
    })
}

const dupPreview = computed(() => {
    if (!dupTarget.value) return []
    return selectedTingkat.value.map(t => ({
        tingkat: t,
        kode: t + dupTarget.value.paralel,
        paralel: dupTarget.value.paralel,
        prodi: dupTarget.value.program_studi?.kode ?? '—',
    })).sort((a, b) => a.tingkat - b.tingkat)
})
</script>

<template>
    <Head title="Kelas / Rombel" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Master Data / Kelas (Rombel)</span></template>

        <PageHeader title="Kelas / Rombel" description="Kelola rombongan belajar per prodi dan blok. Gunakan Duplikasi Cepat untuk menyalin kelas ke tingkat lain sekaligus.">
            <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Tambah Kelas
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="kelass.map(k => ({
            ...k,
            prodi: k.program_studi?.kode ?? '—',
            blok: k.blok ? 'Blok ' + k.blok.nomor : '—',
        }))">
            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <!-- Duplikasi Cepat -->
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-sukses hover:bg-green-50 transition-colors" title="Duplikasi Cepat" @click="openDuplikasi(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                    </button>
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint transition-colors" title="Edit" @click="openEdit(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </button>
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors" title="Hapus" @click="askDelete(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                    </button>
                </div>
            </template>
        </DataTable>

        <FormModal :show="showForm" :title="editId ? 'Edit Kelas' : 'Tambah Kelas'" max-width="md" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Program Studi <span class="text-bahaya">*</span></label>
                        <SelectInput
                            v-model="form.program_studi_id"
                            :options="programStudis"
                            value-key="id"
                            label-key="kode"
                            placeholder="— Pilih Prodi —"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Blok <span class="text-bahaya">*</span></label>
                        <SelectInput
                            v-model="form.blok_id"
                            :options="bloks"
                            value-key="id"
                            :label-fn="b => 'Blok ' + b.nomor"
                            placeholder="— Pilih Blok —"
                        />
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Tingkat <span class="text-bahaya">*</span></label>
                        <input v-model.number="form.tingkat" type="number" min="1" max="8" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Paralel <span class="text-bahaya">*</span></label>
                        <input v-model="form.paralel" type="text" placeholder="A" maxlength="2" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary uppercase" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Kode Kelas</label>
                        <input v-model="form.kode" type="text" placeholder="Otomatis" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        <p class="text-[10px] text-abu-sekunder mt-1">Otomatis dari Tingkat+Paralel</p>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Jumlah Mahasiswa</label>
                    <input v-model.number="form.jumlah_mahasiswa" type="number" min="1" max="60" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                </div>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah Kelas') }}
                </button>
            </template>
        </FormModal>

        <ConfirmModal ref="confirmRef" :message="`Hapus kelas '${deleteTarget?.kode}'?`" @confirm="doDelete" />

        <!-- Modal Duplikasi Cepat -->
        <FormModal :show="showDuplikasi" title="Duplikasi Cepat Kelas" max-width="lg" @close="showDuplikasi = false">
            <div v-if="dupTarget" class="space-y-4">
                <!-- Sumber -->
                <div class="flex items-center gap-3 p-3 rounded-xl bg-biru-tint-2 border border-garis">
                    <div class="w-8 h-8 rounded-lg bg-biru-primary flex items-center justify-center flex-shrink-0">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-abu-sekunder">Kelas sumber (akan diduplikasi)</p>
                        <p class="text-sm font-semibold text-abu-teks font-mono">{{ dupTarget.kode }} — {{ dupTarget.program_studi?.kode ?? '—' }}</p>
                        <p class="text-xs text-abu-sekunder">Tingkat {{ dupTarget.tingkat }} · Paralel {{ dupTarget.paralel }} · {{ dupTarget.jumlah_mahasiswa }} mahasiswa</p>
                    </div>
                </div>

                <!-- Pilih tingkat tujuan -->
                <div>
                    <p class="text-xs font-semibold text-abu-teks mb-2">Duplikasi ke tingkat:</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="t in tingkatOptions"
                            :key="t"
                            type="button"
                            :disabled="t === dupTarget.tingkat"
                            :class="[
                                'px-3 py-1.5 rounded-lg text-xs font-medium transition-colors border',
                                t === dupTarget.tingkat
                                    ? 'bg-biru-tint text-biru-300 border-garis cursor-not-allowed opacity-50'
                                    : selectedTingkat.includes(t)
                                        ? 'bg-biru-primary text-white border-biru-primary'
                                        : 'bg-white text-abu-teks border-garis hover:bg-biru-tint-2'
                            ]"
                            @click="toggleTingkat(t)"
                        >
                            Tingkat {{ t }}
                        </button>
                    </div>
                    <p class="text-[10px] text-abu-sekunder mt-1.5">Tingkat {{ dupTarget.tingkat }} (sumber) tidak dapat dipilih.</p>
                </div>

                <!-- Preview -->
                <div v-if="dupPreview.length > 0">
                    <p class="text-xs font-semibold text-abu-teks mb-2">Preview kelas yang akan dibuat:</p>
                    <div class="overflow-x-auto rounded-xl border border-garis">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="bg-biru-tint">
                                    <th class="px-3 py-2 text-left font-semibold text-biru-primary">Kode</th>
                                    <th class="px-3 py-2 text-left font-semibold text-biru-primary">Prodi</th>
                                    <th class="px-3 py-2 text-center font-semibold text-biru-primary">Tingkat</th>
                                    <th class="px-3 py-2 text-center font-semibold text-biru-primary">Paralel</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="p in dupPreview" :key="p.tingkat" class="border-t border-garis">
                                    <td class="px-3 py-2 font-mono font-semibold text-abu-teks">{{ p.kode }}</td>
                                    <td class="px-3 py-2 text-abu-teks">{{ p.prodi }}</td>
                                    <td class="px-3 py-2 text-center text-abu-teks">{{ p.tingkat }}</td>
                                    <td class="px-3 py-2 text-center text-abu-teks">{{ p.paralel }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div v-else class="py-4 text-center text-abu-sekunder text-sm">
                    Pilih minimal satu tingkat tujuan.
                </div>
            </div>

            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showDuplikasi = false">
                    Batal
                </button>
                <button type="button"
                    :disabled="selectedTingkat.length === 0 || dupForm.processing"
                    class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors disabled:opacity-60"
                    @click="submitDuplikasi">
                    {{ dupForm.processing ? 'Memproses…' : `Duplikasi (${selectedTingkat.length} kelas)` }}
                </button>
            </template>
        </FormModal>
    </AppLayout>
</template>
