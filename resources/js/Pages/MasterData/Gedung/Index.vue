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
    gedungs:      { type: Array, default: () => [] },
    programStudis:{ type: Array, default: () => [] },
})

const columns = [
    { key: 'kode',   label: 'Kode', mono: true },
    { key: 'nama',   label: 'Nama Gedung' },
    { key: 'prodi',  label: 'Prodi Pemilik' },
    { key: 'is_eksklusif', label: 'Eksklusif', align: 'center' },
    { key: 'jumlah_ruangan', label: 'Ruangan', align: 'center' },
]

const showForm = ref(false)
const editId   = ref(null)
const form     = useForm({ kode: '', nama: '', program_studi_id: '', is_eksklusif: false })

const openCreate = () => { editId.value = null; form.reset(); showForm.value = true }
const openEdit   = (row) => {
    editId.value = row.id
    form.kode = row.kode; form.nama = row.nama
    form.program_studi_id = row.program_studi_id ?? ''
    form.is_eksklusif = !!row.is_eksklusif
    showForm.value = true
}
const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value ? form.put(route('gedung.update', editId.value), opts) : form.post(route('gedung.store'), opts)
}

const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => { useForm({}).delete(route('gedung.destroy', deleteTarget.value.id)); deleteTarget.value = null }
</script>

<template>
    <Head title="Gedung" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Master Data / Gedung</span></template>

        <PageHeader title="Gedung" description="Kelola gedung dan pengaturan eksklusivitas per prodi (HC-15).">
            <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Tambah Gedung
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="gedungs.map(g => ({
            ...g,
            prodi: g.program_studi?.kode ?? '—',
            jumlah_ruangan: g.ruangans_count ?? g.ruangans?.length ?? 0,
        }))">
            <template #cell-is_eksklusif="{ value }">
                <Badge :variant="value ? 'peringatan' : 'abu'">{{ value ? 'Eksklusif' : 'Umum' }}</Badge>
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

        <FormModal :show="showForm" :title="editId ? 'Edit Gedung' : 'Tambah Gedung'" max-width="md" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Kode <span class="text-bahaya">*</span></label>
                        <input v-model="form.kode" type="text" placeholder="mis. A" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Nama Gedung <span class="text-bahaya">*</span></label>
                        <input v-model="form.nama" type="text" placeholder="mis. Gedung A" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Prodi Pemilik (jika eksklusif)</label>
                    <SelectInput
                        v-model="form.program_studi_id"
                        :options="programStudis"
                        value-key="id"
                        :label-fn="ps => ps.kode + ' — ' + ps.nama"
                        placeholder="— Gedung Umum (semua prodi) —"
                    />
                </div>
                <div class="flex items-center gap-3">
                    <input id="gd_eksklusif" v-model="form.is_eksklusif" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                    <label for="gd_eksklusif" class="text-sm text-abu-teks">Gedung Eksklusif (hanya 1 prodi)</label>
                </div>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah') }}
                </button>
            </template>
        </FormModal>

        <ConfirmModal ref="confirmRef" :message="`Hapus gedung '${deleteTarget?.nama}'? Seluruh ruangan di gedung ini juga akan terhapus.`" @confirm="doDelete" />
    </AppLayout>
</template>
