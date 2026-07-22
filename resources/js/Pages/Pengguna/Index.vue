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
    users:         { type: Array, default: () => [] },
    programStudis: { type: Array, default: () => [] },
})

const columns = [
    { key: 'name',  label: 'Nama' },
    { key: 'email', label: 'Email', mono: true },
    { key: 'role',  label: 'Peran', align: 'center' },
    { key: 'prodis', label: 'Prodi yang Dikelola' },
]

const showForm = ref(false)
const editId   = ref(null)
const form     = useForm({
    name: '', email: '', password: '', password_confirmation: '',
    role: 'kaprodi', program_studi_ids: [],
})

const openCreate = () => { editId.value = null; form.reset(); form.role = 'kaprodi'; showForm.value = true }
const openEdit   = (row) => {
    editId.value = row.id
    form.name = row.name; form.email = row.email; form.password = ''; form.password_confirmation = ''
    form.role = row.role
    form.program_studi_ids = row.program_studis?.map(p => p.id) ?? []
    showForm.value = true
}
const submitForm = () => {
    const opts = { onSuccess: () => { showForm.value = false; if (!editId.value) form.reset() } }
    editId.value ? form.put(route('pengguna.update', editId.value), opts) : form.post(route('pengguna.store'), opts)
}

const confirmRef   = ref(null)
const deleteTarget = ref(null)
const askDelete    = (row) => { deleteTarget.value = row; confirmRef.value.open() }
const doDelete     = () => { useForm({}).delete(route('pengguna.destroy', deleteTarget.value.id)); deleteTarget.value = null }

const roleVariant = (role) => ({ admin: 'bahaya', kaprodi: 'biru', validator: 'peringatan' }[role] ?? 'default')
const roleLabel   = (role) => ({ admin: 'Admin Sistem', kaprodi: 'Kaprodi', validator: 'Validator' }[role] ?? role)
</script>

<template>
    <Head title="Pengguna" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Pengguna Sistem</span></template>

        <PageHeader title="Pengguna" description="Kelola akun pengguna dan peran (Admin, Kaprodi, Validator).">
            <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" @click="openCreate">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                Tambah Pengguna
            </button>
        </PageHeader>

        <DataTable :columns="columns" :rows="users.map(u => ({
            ...u,
            prodis: u.role === 'admin' ? 'Semua prodi' : (u.program_studis?.map(p => p.kode).join(', ') || '—'),
        }))">
            <template #cell-role="{ value }">
                <Badge :variant="roleVariant(value)">{{ roleLabel(value) }}</Badge>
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

        <!-- Form Modal -->
        <FormModal :show="showForm" :title="editId ? 'Edit Pengguna' : 'Tambah Pengguna'" max-width="lg" @close="showForm = false">
            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Nama Lengkap <span class="text-bahaya">*</span></label>
                        <input v-model="form.name" type="text" placeholder="mis. Budi Santoso" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        <p v-if="form.errors.name" class="text-bahaya text-xs mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Email <span class="text-bahaya">*</span></label>
                        <input v-model="form.email" type="email" placeholder="email@politeknikatipadang.ac.id" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        <p v-if="form.errors.email" class="text-bahaya text-xs mt-1">{{ form.errors.email }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">
                            {{ editId ? 'Password Baru (kosongkan jika tidak diubah)' : 'Password *' }}
                        </label>
                        <input v-model="form.password" type="password" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        <p v-if="form.errors.password" class="text-bahaya text-xs mt-1">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Konfirmasi Password</label>
                        <input v-model="form.password_confirmation" type="password" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Peran <span class="text-bahaya">*</span></label>
                    <SelectInput
                        v-model="form.role"
                        :options="[
                            { value: 'admin',     label: 'Admin Sistem (akses penuh)' },
                            { value: 'kaprodi',   label: 'Kaprodi (kelola jadwal prodi sendiri)' },
                            { value: 'validator', label: 'Validator (review & sahkan jadwal)' },
                        ]"
                        value-key="value"
                        label-key="label"
                        placeholder="— Pilih Peran —"
                    />
                </div>
                <div v-if="form.role !== 'admin'">
                    <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Program Studi yang Dikelola</label>
                    <div class="space-y-1.5 max-h-40 overflow-y-auto border border-garis rounded-lg p-3">
                        <label v-for="ps in programStudis" :key="ps.id" class="flex items-center gap-2 text-sm text-abu-teks">
                            <input type="checkbox" :value="ps.id" v-model="form.program_studi_ids" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                            {{ ps.kode }} — {{ ps.nama }}
                        </label>
                    </div>
                </div>
            </form>
            <template #footer>
                <button type="button" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors" @click="showForm = false">Batal</button>
                <button type="button" class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" :disabled="form.processing" @click="submitForm">
                    {{ form.processing ? 'Menyimpan…' : (editId ? 'Simpan' : 'Tambah Pengguna') }}
                </button>
            </template>
        </FormModal>

        <ConfirmModal ref="confirmRef" :message="`Hapus pengguna '${deleteTarget?.name}'?`" @confirm="doDelete" />
    </AppLayout>
</template>
