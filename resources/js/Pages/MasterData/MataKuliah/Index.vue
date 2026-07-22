<script setup>
import { ref } from 'vue'
import { useForm, Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import DataTable from '@/Components/Sipenjad/DataTable.vue'
import Badge from '@/Components/Sipenjad/Badge.vue'
import FormModal from '@/Components/Sipenjad/FormModal.vue'
import ConfirmModal from '@/Components/Sipenjad/ConfirmModal.vue'
import SelectInput  from '@/Components/Sipenjad/SelectInput.vue'

const props = defineProps({
    mataKuliahs:      { type: Array, default: () => [] },
    programStudis:    { type: Array, default: () => [] },
    bloks:            { type: Array, default: () => [] },
    spesialisasiLabs: { type: Array, default: () => [] },
})

const columns = [
    { key: 'kode',     label: 'Kode', mono: true },
    { key: 'nama',     label: 'Mata Kuliah' },
    { key: 'prodi',    label: 'Prodi' },
    { key: 'sks',      label: 'SKS', align: 'center' },
    { key: 'tipe',     label: 'Tipe', align: 'center' },
    { key: 'semester_tingkat', label: 'Tingkat', align: 'center' },
    { key: 'punya_komponen_praktikum', label: '+Praktikum', align: 'center' },
]

const showForm = ref(false)
const editId   = ref(null)
const form = useForm({
    kode: '', nama: '', program_studi_id: '', blok_id: '',
    semester_tingkat: 1, sks: 2, tipe: 'TEORI',
    punya_komponen_praktikum: false, jumlah_pertemuan: 1,
    butuh_lab_spesialisasi: '', durasi_menit: '',
})

const openCreate = () => { editId.value = null; form.reset(); form.sks = 2; form.semester_tingkat = 1; form.jumlah_pertemuan = 1; showForm.value = true }
const openEdit   = (row) => {
    editId.value = row.id
    Object.assign(form, {
        kode: row.kode, nama: row.nama,
        program_studi_id: row.program_studi_id,
        blok_id: row.blok_id,
        semester_tingkat: row.semester_tingkat,
        sks: row.sks, tipe: row.tipe,
        punya_komponen_praktikum: !!row.punya_komponen_praktikum,
        jumlah_pertemuan: row.jumlah_pertemuan,
        butuh_lab_spesialisasi: row.butuh_lab_spesialisasi ?? '',
        durasi_menit: row.durasi_menit ?? '',
    })
    showForm.value = true
}
const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value ? form.put(route('mata-kuliah.update', editId.value), opts) : form.post(route('mata-kuliah.store'), opts)
}

const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => { useForm({}).delete(route('mata-kuliah.destroy', deleteTarget.value.id)); deleteTarget.value = null }
</script>

<template>
    <Head title="Mata Kuliah" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Master Data / Mata Kuliah</span></template>

        <PageHeader title="Mata Kuliah" description="Kelola mata kuliah per prodi dan blok, termasuk komponen praktikum dan jumlah pertemuan.">
            <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Tambah Matkul
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="mataKuliahs.map(m => ({
            ...m,
            prodi: m.program_studi?.kode ?? '—',
        }))">
            <template #cell-tipe="{ value }">
                <Badge :variant="value === 'TEORI' ? 'biru' : 'abu'">{{ value }}</Badge>
            </template>
            <template #cell-punya_komponen_praktikum="{ value }">
                <span v-if="value" class="text-sukses font-semibold text-xs">✓ Ya</span>
                <span v-else class="text-abu-sekunder text-xs">—</span>
            </template>
            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint transition-colors" title="Edit" @click="openEdit(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </button>
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors" title="Hapus" @click="askDelete(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                    </button>
                </div>
            </template>
        </DataTable>

        <FormModal :show="showForm" :title="editId ? 'Edit Mata Kuliah' : 'Tambah Mata Kuliah'" max-width="2xl" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Kode Matkul <span class="text-bahaya">*</span></label>
                        <input v-model="form.kode" type="text" placeholder="mis. MLIA-101" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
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
                </div>
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Nama Mata Kuliah <span class="text-bahaya">*</span></label>
                    <input v-model="form.nama" type="text" placeholder="mis. Matematika Industri" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                </div>
                <div class="grid grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Blok</label>
                        <SelectInput
                            v-model="form.blok_id"
                            :options="bloks"
                            value-key="id"
                            :label-fn="b => 'Blok ' + b.nomor"
                            placeholder="—"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Tingkat</label>
                        <input v-model.number="form.semester_tingkat" type="number" min="1" max="8" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">SKS</label>
                        <input v-model.number="form.sks" type="number" min="1" max="6" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Jml Pertemuan</label>
                        <input v-model.number="form.jumlah_pertemuan" type="number" min="1" max="4" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Tipe</label>
                        <SelectInput
                            v-model="form.tipe"
                            :options="['TEORI', 'PRAKTIKUM']"
                        />
                    </div>
                    <div v-if="form.tipe === 'PRAKTIKUM'">
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Butuh Lab Spesialisasi</label>
                        <input v-model="form.butuh_lab_spesialisasi" type="text" maxlength="50" placeholder="mis. KIMIA, FISIKA (kosongkan jika tidak spesifik)" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <label class="flex items-center gap-2 text-sm text-abu-teks">
                        <input v-model="form.punya_komponen_praktikum" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                        Punya Komponen Praktikum (HC-16)
                    </label>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Override Durasi (menit, kosongkan = otomatis)</label>
                        <input v-model.number="form.durasi_menit" type="number" min="30" placeholder="Otomatis dari AturanDurasi" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                </div>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah') }}
                </button>
            </template>
        </FormModal>

        <ConfirmModal ref="confirmRef" :message="`Hapus mata kuliah '${deleteTarget?.nama}'?`" @confirm="doDelete" />
    </AppLayout>
</template>
