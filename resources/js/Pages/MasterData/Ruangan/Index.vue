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
    ruangans:         { type: Array, default: () => [] },
    gedungs:          { type: Array, default: () => [] },
    programStudis:    { type: Array, default: () => [] },
    spesialisasiLabs: { type: Array, default: () => [] },
})

const columns = [
    { key: 'kode',         label: 'Kode', mono: true },
    { key: 'gedung',       label: 'Gedung' },
    { key: 'tipe',         label: 'Tipe', align: 'center' },
    { key: 'spesialisasi', label: 'Spesialisasi Lab' },
    { key: 'kapasitas',    label: 'Kapasitas', align: 'center' },
    { key: 'is_eksklusif', label: 'Eksklusif', align: 'center' },
    { key: 'is_aktif',     label: 'Status', align: 'center' },
]

const showForm = ref(false)
const editId   = ref(null)
const form     = useForm({
    kode: '', gedung_id: '', tipe: 'KELAS',
    kapasitas: 40, spesialisasi_lab_id: '', program_studi_id: '',
    is_eksklusif: false, is_aktif: true,
})

const openCreate = () => { editId.value = null; form.reset(); form.tipe = 'KELAS'; form.kapasitas = 40; form.is_aktif = true; showForm.value = true }
const openEdit   = (row) => {
    editId.value = row.id
    Object.assign(form, {
        kode: row.kode, gedung_id: row.gedung_id ?? '',
        tipe: row.tipe, kapasitas: row.kapasitas,
        spesialisasi_lab_id: row.spesialisasi_lab_id ?? '',
        program_studi_id: row.program_studi_id ?? '',
        is_eksklusif: !!row.is_eksklusif, is_aktif: !!row.is_aktif,
    })
    showForm.value = true
}
const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value ? form.put(route('ruangan.update', editId.value), opts) : form.post(route('ruangan.store'), opts)
}

const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => { useForm({}).delete(route('ruangan.destroy', deleteTarget.value.id)); deleteTarget.value = null }
</script>

<template>
    <Head title="Ruangan" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Master Data / Ruangan</span></template>

        <PageHeader title="Ruangan" description="Kelola ruangan kelas dan laboratorium beserta spesialisasi dan eksklusivitas.">
            <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Tambah Ruangan
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="ruangans.map(r => ({
            ...r,
            gedung: r.gedung?.kode ?? '—',
            spesialisasi: r.spesialisasi_lab?.kode ?? (r.tipe === 'KELAS' ? '—' : '—'),
        }))">
            <template #cell-tipe="{ value }">
                <Badge :variant="value === 'KELAS' ? 'biru' : 'abu'">{{ value }}</Badge>
            </template>
            <template #cell-is_eksklusif="{ value }">
                <Badge :variant="value ? 'peringatan' : 'default'">{{ value ? 'Eksklusif' : 'Umum' }}</Badge>
            </template>
            <template #cell-is_aktif="{ value }">
                <Badge :variant="value ? 'sukses' : 'abu'">{{ value ? 'Aktif' : 'Off' }}</Badge>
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

        <!-- Form modal -->
        <FormModal :show="showForm" :title="editId ? 'Edit Ruangan' : 'Tambah Ruangan'" max-width="lg" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Kode Ruangan <span class="text-bahaya">*</span></label>
                        <input v-model="form.kode" type="text" placeholder="mis. A.103" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Gedung</label>
                        <SelectInput
                            v-model="form.gedung_id"
                            :options="gedungs"
                            value-key="id"
                            :label-fn="g => g.kode + ' — ' + g.nama"
                            placeholder="— Pilih Gedung —"
                        />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Tipe <span class="text-bahaya">*</span></label>
                        <SelectInput
                            v-model="form.tipe"
                            :options="['KELAS', 'LAB']"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Kapasitas</label>
                        <input v-model.number="form.kapasitas" type="number" min="1" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                </div>
                <div v-if="form.tipe === 'LAB'">
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Spesialisasi Lab</label>
                    <SelectInput
                        v-model="form.spesialisasi_lab_id"
                        :options="spesialisasiLabs"
                        value-key="id"
                        :label-fn="s => s.kode + ' — ' + s.nama"
                        placeholder="— Pilih Spesialisasi —"
                    />
                </div>
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Prodi Pemilik (jika eksklusif)</label>
                    <SelectInput
                        v-model="form.program_studi_id"
                        :options="programStudis"
                        value-key="id"
                        :label-fn="ps => ps.kode + ' — ' + ps.nama"
                        placeholder="— Umum (semua prodi) —"
                    />
                </div>
                <div class="flex items-center gap-6">
                    <label class="flex items-center gap-2 text-sm text-abu-teks">
                        <input v-model="form.is_eksklusif" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                        Eksklusif
                    </label>
                    <label class="flex items-center gap-2 text-sm text-abu-teks">
                        <input v-model="form.is_aktif" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                        Aktif
                    </label>
                </div>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah') }}
                </button>
            </template>
        </FormModal>

        <ConfirmModal ref="confirmRef" :message="`Hapus ruangan '${deleteTarget?.kode}'?`" @confirm="doDelete" />
    </AppLayout>
</template>
