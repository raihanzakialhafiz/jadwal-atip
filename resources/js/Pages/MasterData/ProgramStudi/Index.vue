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
    programStudis: { type: Array, default: () => [] },
    jenjangList:   { type: Array, default: () => [] },
})

const columns = [
    { key: 'kode',  label: 'Kode',          mono: true },
    { key: 'nama',  label: 'Program Studi' },
    { key: 'jenjang', label: 'Jenjang' },
    { key: 'jumlah_kelas', label: 'Kelas', align: 'center' },
]

// ── Form modal ────────────────────────────────────────────────────────
const showForm = ref(false)
const editId   = ref(null)
const form     = useForm({ kode: '', nama: '', jenjang_id: '' })

const openCreate = () => {
    editId.value = null
    form.reset()
    showForm.value = true
}

const openEdit = (row) => {
    editId.value = row.id
    form.kode = row.kode
    form.nama = row.nama
    form.jenjang_id = row.jenjang_id ?? ''
    showForm.value = true
}

const submitForm = () => {
    if (editId.value) {
        form.put(route('program-studi.update', editId.value), {
            onSuccess: () => { showForm.value = false }
        })
    } else {
        form.post(route('program-studi.store'), {
            onSuccess: () => { showForm.value = false; form.reset() }
        })
    }
}

// ── Confirm delete ────────────────────────────────────────────────────
const confirmRef = ref(null)
const deleteTarget = ref(null)

const askDelete = (row) => {
    deleteTarget.value = row
    confirmRef.value.open()
}

const doDelete = () => {
    if (!deleteTarget.value) return
    useForm({}).delete(route('program-studi.destroy', deleteTarget.value.id))
    deleteTarget.value = null
}
</script>

<template>
    <Head title="Program Studi" />
    <AppLayout>
        <template #header>
            <span class="text-abu-teks font-semibold text-sm">Master Data / Program Studi</span>
        </template>

        <PageHeader title="Program Studi" description="Kelola data program studi yang ada di Politeknik ATI Padang.">
            <button
                type="button"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors"
                @click="openCreate"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Prodi
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="programStudis" empty-message="Belum ada program studi. Klik Tambah Prodi untuk memulai.">
            <template #cell-jenjang="{ row }">
                <Badge variant="biru">{{ row.jenjang?.kode ?? row.jenjang ?? '—' }}</Badge>
            </template>
            <template #cell-jumlah_kelas="{ value }">
                <span class="font-semibold text-biru-primary">{{ value ?? 0 }}</span>
            </template>
            <template #actions="{ row }">
                <div class="flex items-center justify-end gap-1">
                    <button
                        type="button"
                        class="p-1.5 rounded-lg text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint transition-colors"
                        title="Edit"
                        @click="openEdit(row)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors"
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

        <!-- Form Modal -->
        <FormModal :show="showForm" :title="editId ? 'Edit Program Studi' : 'Tambah Program Studi'" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Kode Prodi <span class="text-bahaya">*</span></label>
                    <input
                        v-model="form.kode"
                        type="text"
                        placeholder="mis. MLIA"
                        class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary"
                        :class="{ 'border-bahaya': form.errors.kode }"
                    />
                    <p v-if="form.errors.kode" class="text-bahaya text-xs mt-1">{{ form.errors.kode }}</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Nama Program Studi <span class="text-bahaya">*</span></label>
                    <input
                        v-model="form.nama"
                        type="text"
                        placeholder="mis. Manajemen Logistik Industri Agro"
                        class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary"
                        :class="{ 'border-bahaya': form.errors.nama }"
                    />
                    <p v-if="form.errors.nama" class="text-bahaya text-xs mt-1">{{ form.errors.nama }}</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Jenjang</label>
                    <SelectInput
                        v-model="form.jenjang_id"
                        :options="jenjangList"
                        value-key="id"
                        :label-fn="j => j.kode + ' — ' + j.nama"
                        placeholder="— Pilih Jenjang —"
                    />
                </div>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors disabled:opacity-60" :disabled="form.processing" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan Perubahan' : 'Tambah Prodi') }}
                </button>
            </template>
        </FormModal>

        <!-- Confirm Delete -->
        <ConfirmModal
            ref="confirmRef"
            :message="`Hapus program studi '${deleteTarget?.nama}'? Data terkait (kelas, matkul) juga akan terpengaruh.`"
            @confirm="doDelete"
        />
    </AppLayout>
</template>
