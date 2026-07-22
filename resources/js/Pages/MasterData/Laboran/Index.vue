<script setup>
import { ref } from 'vue'
import { useForm, Head } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import DataTable from '@/Components/Sipenjad/DataTable.vue'
import Badge from '@/Components/Sipenjad/Badge.vue'
import FormModal from '@/Components/Sipenjad/FormModal.vue'
import ConfirmModal from '@/Components/Sipenjad/ConfirmModal.vue'
import KetidaktersediaanModal from '@/Components/Sipenjad/KetidaktersediaanModal.vue'

const props = defineProps({
    laborans: { type: Array, default: () => [] },
})

const columns = [
    { key: 'nama',    label: 'Nama Laboran' },
    { key: 'ruangan', label: 'Lab yang Dikuasai' },
    { key: 'is_aktif',label: 'Status', align: 'center' },
]

const showForm  = ref(false)
const editId    = ref(null)
const form      = useForm({ nama: '', is_aktif: true })

const openCreate = () => { editId.value = null; form.reset(); form.is_aktif = true; showForm.value = true }
const openEdit   = (row) => { editId.value = row.id; form.nama = row.nama; form.is_aktif = !!row.is_aktif; showForm.value = true }
const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value ? form.put(route('laboran.update', editId.value), opts) : form.post(route('laboran.store'), opts)
}

const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => { useForm({}).delete(route('laboran.destroy', deleteTarget.value.id)); deleteTarget.value = null }

const showKetidak     = ref(false)
const selectedLaboran = ref(null)
const openKetidak     = (row) => { selectedLaboran.value = row; showKetidak.value = true }
</script>

<template>
    <Head title="Laboran" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Master Data / Laboran</span></template>

        <PageHeader title="Laboran" description="Kelola data laboran beserta lab yang dikuasai.">
            <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Tambah Laboran
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="laborans.map(l => ({
            ...l,
            ruangan: l.ruangans?.map(r => r.kode).join(', ') || '—',
        }))">
            <template #cell-is_aktif="{ value }">
                <Badge :variant="value ? 'sukses' : 'abu'">{{ value ? 'Aktif' : 'Nonaktif' }}</Badge>
            </template>
            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <!-- Ketidaktersediaan -->
                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-peringatan hover:bg-orange-50 transition-colors" title="Ketidaktersediaan" @click="openKetidak(row)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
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

        <FormModal :show="showForm" :title="editId ? 'Edit Laboran' : 'Tambah Laboran'" max-width="md" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Nama Laboran <span class="text-bahaya">*</span></label>
                    <input v-model="form.nama" type="text" placeholder="mis. Fadli Harpiyanto, A.Md" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" :class="{ 'border-bahaya': form.errors.nama }" />
                    <p v-if="form.errors.nama" class="text-bahaya text-xs mt-1">{{ form.errors.nama }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <input id="la_aktif" v-model="form.is_aktif" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                    <label for="la_aktif" class="text-sm text-abu-teks">Laboran Aktif</label>
                </div>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" :disabled="form.processing" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah') }}
                </button>
            </template>
        </FormModal>

        <ConfirmModal ref="confirmRef" :message="`Hapus laboran '${deleteTarget?.nama}'?`" @confirm="doDelete" />

        <KetidaktersediaanModal
            v-if="selectedLaboran"
            :show="showKetidak"
            :judul="selectedLaboran.nama"
            :ketidaks="selectedLaboran.ketidaktersediaan ?? []"
            jenis="LABORAN"
            :referensi-id="selectedLaboran.id"
            store-route="ketidaktersediaan.store"
            destroy-route="ketidaktersediaan-laboran.destroy"
            @close="showKetidak = false"
        />
    </AppLayout>
</template>
