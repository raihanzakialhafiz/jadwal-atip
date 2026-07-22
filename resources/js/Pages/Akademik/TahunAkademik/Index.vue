<script setup>
import { ref } from 'vue'
import { useForm, Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import DataTable from '@/Components/Sipenjad/DataTable.vue'
import Badge from '@/Components/Sipenjad/Badge.vue'
import FormModal from '@/Components/Sipenjad/FormModal.vue'
import ConfirmModal from '@/Components/Sipenjad/ConfirmModal.vue'

const props = defineProps({
    tahunAkademiks: { type: Array, default: () => [] },
})

const columns = [
    { key: 'tahun',    label: 'Tahun Akademik', mono: true },
    { key: 'semester_count', label: 'Semester', align: 'center' },
    { key: 'is_aktif', label: 'Status', align: 'center' },
]

const showForm = ref(false)
const editId   = ref(null)
const form     = useForm({ tahun: '', is_aktif: false })

const openCreate = () => { editId.value = null; form.reset(); showForm.value = true }
const openEdit   = (row) => { editId.value = row.id; form.tahun = row.tahun; form.is_aktif = !!row.is_aktif; showForm.value = true }
const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value ? form.put(route('tahun-akademik.update', editId.value), opts) : form.post(route('tahun-akademik.store'), opts)
}

const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => { useForm({}).delete(route('tahun-akademik.destroy', deleteTarget.value.id)); deleteTarget.value = null }

const setAktif = (id) => useForm({}).patch(route('tahun-akademik.aktif', id))
</script>

<template>
    <Head title="Tahun Akademik" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Akademik / Tahun Akademik</span></template>

        <PageHeader title="Tahun Akademik" description="Kelola tahun akademik dan tandai mana yang sedang aktif.">
            <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Tambah Tahun
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="tahunAkademiks.map(ta => ({
            ...ta,
            semester_count: ta.semesters_count ?? ta.semesters?.length ?? 0,
        }))">
            <template #cell-is_aktif="{ value, row }">
                <div class="flex items-center justify-center gap-2">
                    <Badge :variant="value ? 'sukses' : 'abu'">{{ value ? 'Aktif' : 'Nonaktif' }}</Badge>
                    <button v-if="!value" type="button" class="text-[10px] text-biru-primary hover:underline" @click="setAktif(row.id)">Jadikan Aktif</button>
                </div>
            </template>
            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint transition-colors" @click="openEdit(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    </button>
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors" @click="askDelete(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                    </button>
                </div>
            </template>
        </DataTable>

        <FormModal :show="showForm" :title="editId ? 'Edit Tahun Akademik' : 'Tambah Tahun Akademik'" max-width="sm" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Tahun Akademik <span class="text-bahaya">*</span></label>
                    <input v-model="form.tahun" type="text" placeholder="mis. 2025/2026" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    <p class="text-[10px] text-abu-sekunder mt-1">Format: YYYY/YYYY</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-abu-teks">
                    <input v-model="form.is_aktif" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                    Jadikan Tahun Aktif
                </label>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah') }}
                </button>
            </template>
        </FormModal>

        <ConfirmModal ref="confirmRef" :message="`Hapus tahun akademik '${deleteTarget?.tahun}'? Semua semester dan blok di dalamnya juga akan terhapus.`" @confirm="doDelete" />
    </AppLayout>
</template>
