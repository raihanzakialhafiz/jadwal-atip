<script setup>
import { ref, computed } from 'vue'
import { useForm, Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import DataTable from '@/Components/Sipenjad/DataTable.vue'
import Badge from '@/Components/Sipenjad/Badge.vue'
import FormModal from '@/Components/Sipenjad/FormModal.vue'
import ConfirmModal from '@/Components/Sipenjad/ConfirmModal.vue'
import KetidaktersediaanModal from '@/Components/Sipenjad/KetidaktersediaanModal.vue'
import KompetensiDosenModal from '@/Components/Sipenjad/KompetensiDosenModal.vue'
import SelectInput          from '@/Components/Sipenjad/SelectInput.vue'

const props = defineProps({
    dosens:             { type: Array,   default: () => [] },
    programStudis:      { type: Array,   default: () => [] },
    mataKuliahOptions:  { type: Array,   default: () => [] },
    isKaprodi:          { type: Boolean, default: false },
    myProdiId:          { type: [Number, String, null], default: null },
})

// Kaprodi hanya bisa lihat & tambah — tombol hapus disembunyikan
const canDelete = computed(() => !props.isKaprodi)

const columns = computed(() => {
    const base = [
        { key: 'nidn',           label: 'NIDN',              mono: true },
        { key: 'nama_lengkap',   label: 'Nama Dosen' },
        { key: 'mata_kuliahs',   label: 'Mata Kuliah Diampu' },
        { key: 'beban_sks_maks', label: 'Beban Maks', align: 'center' },
        { key: 'is_aktif',       label: 'Status',     align: 'center' },
    ]
    // Kolom prodi hanya relevan untuk admin (kaprodi sudah tahu prodinya)
    if (!props.isKaprodi) {
        base.splice(2, 0, { key: 'prodi', label: 'Prodi Asal' })
    }
    return base
})

// ── Form add/edit ─────────────────────────────────────────────
const showForm = ref(false)
const editId   = ref(null)
const form     = useForm({
    nidn: '', nama: '', gelar: '',
    program_studi_id: props.myProdiId ?? '',
    beban_sks_maks: 12, is_aktif: true,
})

const openCreate = () => {
    editId.value = null
    form.reset()
    form.beban_sks_maks = 12
    form.is_aktif = true
    // Kaprodi: lock prodi ke prodinya
    form.program_studi_id = props.myProdiId ?? ''
    showForm.value = true
}

const openEdit = (row) => {
    editId.value = row.id
    form.nidn             = row.nidn ?? ''
    form.nama             = row.nama
    form.gelar            = row.gelar ?? ''
    form.program_studi_id = row.program_studi_id ?? ''
    form.beban_sks_maks   = row.beban_sks_maks ?? 12
    form.is_aktif         = !!row.is_aktif
    showForm.value = true
}

const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value
        ? form.put(route('dosen.update', editId.value), opts)
        : form.post(route('dosen.store'), opts)
}

// ── Delete ────────────────────────────────────────────────────
const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => {
    useForm({}).delete(route('dosen.destroy', deleteTarget.value.id))
    deleteTarget.value = null
}

// ── Ketidaktersediaan ─────────────────────────────────────────
const showKetidak   = ref(false)
const selectedDosen = ref(null)
const openKetidak   = (row) => { selectedDosen.value = row; showKetidak.value = true }

// ── Kompetensi ────────────────────────────────────────────────
const showKompetensi     = ref(false)
const selectedKompetensi = ref(null)
const openKompetensi     = (row) => { selectedKompetensi.value = row; showKompetensi.value = true }

// ── Row transform ─────────────────────────────────────────────
const rows = computed(() => props.dosens.map(d => ({
    ...d,
    nama_lengkap: (d.gelar ? d.gelar + ' ' : '') + d.nama,
    prodi:        d.program_studi?.kode ?? '—',
    mata_kuliahs: d.mata_kuliahs ?? [],
})))
</script>

<template>
    <Head title="Dosen" />
    <AppLayout>
        <template #header>
            <span class="text-abu-teks font-semibold text-sm">
                {{ isKaprodi ? 'Dosen' : 'Master Data / Dosen' }}
            </span>
        </template>

        <PageHeader
            :title="isKaprodi ? 'Dosen Program Studi' : 'Dosen'"
            :description="isKaprodi
                ? 'Data dosen yang mengajar di program studi Anda.'
                : 'Kelola data dosen, kompetensi, dan ketidaktersediaan.'"
        >
            <button type="button" class="btn-primary" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Dosen
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="rows">
            <!-- Kolom mata kuliah diampu -->
            <template #cell-mata_kuliahs="{ value }">
                <div v-if="value && value.length" class="flex flex-wrap gap-1">
                    <span
                        v-for="mk in value.slice(0, 3)"
                        :key="mk.id"
                        class="inline-block px-1.5 py-0.5 rounded text-[10px] font-mono bg-biru-tint text-biru-dark"
                    >{{ mk.kode }}</span>
                    <span v-if="value.length > 3" class="text-abu-sekunder text-[10px]">+{{ value.length - 3 }}</span>
                </div>
                <span v-else class="text-abu-sekunder text-xs">—</span>
            </template>

            <template #cell-is_aktif="{ value }">
                <Badge :variant="value ? 'sukses' : 'abu'">{{ value ? 'Aktif' : 'Nonaktif' }}</Badge>
            </template>

            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <!-- Kompetensi (semua role) -->
                    <button
                        type="button"
                        class="icon-btn text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint"
                        title="Kompetensi mata kuliah"
                        @click="openKompetensi(row)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </button>
                    <!-- Ketidaktersediaan (semua role) -->
                    <button
                        type="button"
                        class="icon-btn text-abu-sekunder hover:text-peringatan hover:bg-orange-50"
                        title="Ketidaktersediaan"
                        @click="openKetidak(row)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                    </button>
                    <!-- Edit (semua role) -->
                    <button
                        type="button"
                        class="icon-btn text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint"
                        title="Edit"
                        @click="openEdit(row)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </button>
                    <!-- Hapus (admin only) -->
                    <button
                        v-if="canDelete"
                        type="button"
                        class="icon-btn text-abu-sekunder hover:text-bahaya hover:bg-red-50"
                        title="Hapus"
                        @click="askDelete(row)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </template>
        </DataTable>

        <!-- ── Form Add/Edit ── -->
        <FormModal
            :show="showForm"
            :title="editId ? 'Edit Dosen' : 'Tambah Dosen'"
            max-width="lg"
            @close="showForm = false"
        >
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2 sm:col-span-1">
                        <label class="field-label">NIDN</label>
                        <input
                            v-model="form.nidn"
                            type="text"
                            placeholder="mis. 0012345678"
                            class="field-input"
                            :class="{ 'border-bahaya': form.errors.nidn }"
                        />
                        <p v-if="form.errors.nidn" class="field-error">{{ form.errors.nidn }}</p>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label class="field-label">Gelar (opsional)</label>
                        <input
                            v-model="form.gelar"
                            type="text"
                            placeholder="mis. Dr. / S.T., M.T."
                            class="field-input"
                        />
                    </div>
                </div>

                <div>
                    <label class="field-label">Nama Lengkap <span class="text-bahaya">*</span></label>
                    <input
                        v-model="form.nama"
                        type="text"
                        placeholder="mis. Budi Santoso"
                        class="field-input"
                        :class="{ 'border-bahaya': form.errors.nama }"
                    />
                    <p v-if="form.errors.nama" class="field-error">{{ form.errors.nama }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="field-label">Prodi Asal</label>
                        <!-- Kaprodi: readonly, tampilkan nama prodi -->
                        <div v-if="isKaprodi && programStudis.length === 1" class="field-input bg-gray-50 text-abu-teks cursor-not-allowed">
                            {{ programStudis[0]?.kode }} — {{ programStudis[0]?.nama }}
                        </div>
                        <SelectInput
                            v-else
                            v-model="form.program_studi_id"
                            :options="programStudis"
                            value-key="id"
                            :label-fn="ps => ps.kode + ' — ' + ps.nama"
                            placeholder="— Pilih Prodi —"
                        />
                    </div>
                    <div>
                        <label class="field-label">Beban Maks (SKS)</label>
                        <input
                            v-model.number="form.beban_sks_maks"
                            type="number" min="1" max="24"
                            class="field-input"
                        />
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <input
                        id="is_aktif"
                        v-model="form.is_aktif"
                        type="checkbox"
                        class="rounded border-garis text-biru-primary focus:ring-biru-primary"
                    />
                    <label for="is_aktif" class="text-sm text-abu-teks">Dosen Aktif</label>
                </div>
            </form>
            <template #footer>
                <button type="button" class="btn-cancel" @click="showForm = false">Batal</button>
                <button
                    type="button"
                    class="btn-primary"
                    :disabled="form.processing"
                    @click="submitForm"
                >
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah Dosen') }}
                </button>
            </template>
        </FormModal>

        <!-- ── Confirm Delete ── -->
        <ConfirmModal
            ref="confirmRef"
            :message="`Hapus dosen '${deleteTarget?.nama}'? Semua kompetensi dan ketidaktersediaan akan ikut terhapus.`"
            @confirm="doDelete"
        />

        <!-- ── Ketidaktersediaan Modal ── -->
        <KetidaktersediaanModal
            v-if="selectedDosen"
            :show="showKetidak"
            :judul="(selectedDosen.gelar ? selectedDosen.gelar + ' ' : '') + selectedDosen.nama"
            :ketidaks="selectedDosen.ketidaktersediaan ?? []"
            jenis="DOSEN"
            :referensi-id="selectedDosen.id"
            store-route="ketidaktersediaan.store"
            destroy-route="ketidaktersediaan-dosen.destroy"
            @close="showKetidak = false"
        />

        <!-- ── Kompetensi Modal ── -->
        <KompetensiDosenModal
            v-if="selectedKompetensi"
            :show="showKompetensi"
            :dosen="selectedKompetensi"
            :assignments="selectedKompetensi.mata_kuliahs ?? []"
            :mata-kuliah-options="mataKuliahOptions"
            @close="showKompetensi = false"
        />
    </AppLayout>
</template>

<style scoped>
.btn-primary {
    @apply inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors disabled:opacity-60;
}
.btn-cancel {
    @apply px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors;
}
.icon-btn {
    @apply p-1.5 rounded-lg transition-colors;
}
.field-label {
    @apply block text-xs font-medium text-abu-sekunder mb-1.5;
}
.field-input {
    @apply w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary;
}
.field-error {
    @apply text-bahaya text-xs mt-1;
}
</style>
