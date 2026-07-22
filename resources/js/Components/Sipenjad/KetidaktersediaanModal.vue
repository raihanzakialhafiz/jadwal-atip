<script setup>
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import FormModal from '@/Components/Sipenjad/FormModal.vue'
import ConfirmModal from '@/Components/Sipenjad/ConfirmModal.vue'

const props = defineProps({
    show:         { type: Boolean, default: false },
    judul:        { type: String, default: '' },
    ketidaks:     { type: Array, default: () => [] },
    jenis:        { type: String, required: true },   // 'dosen' | 'laboran'
    referensiId:  { type: [Number, String], required: true },
    storeRoute:   { type: String, required: true },
    destroyRoute: { type: String, required: true },
})

const emit = defineEmits(['close'])

const HARI_LIST = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU']

const form = useForm({
    jenis:        props.jenis,
    referensi_id: props.referensiId,
    hari:         'SENIN',
    jam_mulai:    '08:00',
    jam_selesai:  '10:00',
    keterangan:   '',
})

watch(() => props.referensiId, (v) => {
    form.referensi_id = v
    form.jenis        = props.jenis
})

const submitAdd = () => {
    form.post(route(props.storeRoute), {
        onSuccess: () => form.reset(),
        preserveScroll: true,
    })
}

const confirmRef    = ref(null)
const hapusTarget   = ref(null)

const askHapus = (k) => { hapusTarget.value = k; confirmRef.value.open() }
const doHapus  = () => {
    useForm({}).delete(route(props.destroyRoute, hapusTarget.value.id), { preserveScroll: true })
    hapusTarget.value = null
}

const fmt = (t) => t?.substring(0, 5) ?? ''
</script>

<template>
    <FormModal :show="show" :title="`Ketidaktersediaan — ${judul}`" max-width="2xl" @close="emit('close')">

        <!-- Form tambah -->
        <div class="border border-garis rounded-xl p-4 mb-4 bg-biru-tint-2 space-y-3">
            <p class="text-xs font-semibold text-abu-teks">Tambah Slot Tidak Tersedia</p>
            <div class="flex flex-wrap gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Hari</label>
                    <select v-model="form.hari" class="rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary">
                        <option v-for="h in HARI_LIST" :key="h" :value="h">{{ h }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Jam Mulai</label>
                    <input v-model="form.jam_mulai" type="time" class="rounded-lg border-garis text-sm w-28 focus:border-biru-primary focus:ring-biru-primary" />
                </div>
                <div>
                    <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Jam Selesai</label>
                    <input v-model="form.jam_selesai" type="time" class="rounded-lg border-garis text-sm w-28 focus:border-biru-primary focus:ring-biru-primary" />
                </div>
                <div class="flex-1 min-w-36">
                    <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Keterangan (opsional)</label>
                    <input v-model="form.keterangan" type="text" placeholder="mis. Mengajar di kampus lain" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                </div>
                <button type="button" :disabled="form.processing"
                    class="px-3 py-2 rounded-lg bg-biru-primary text-white text-sm hover:bg-biru-dark transition-colors disabled:opacity-60"
                    @click="submitAdd">
                    Tambah
                </button>
            </div>
            <p v-if="form.errors.jam_mulai || form.errors.jam_selesai" class="text-bahaya text-xs">
                {{ form.errors.jam_mulai ?? form.errors.jam_selesai }}
            </p>
        </div>

        <!-- Daftar ketidaktersediaan -->
        <div v-if="ketidaks.length === 0" class="py-6 text-center text-abu-sekunder text-sm">
            Belum ada slot ketidaktersediaan.
        </div>
        <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-biru-tint">
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Hari</th>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Jam Mulai</th>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Jam Selesai</th>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Keterangan</th>
                        <th class="px-4 py-2.5 text-right text-xs font-semibold text-biru-primary">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="k in ketidaks" :key="k.id" class="border-t border-garis hover:bg-biru-tint-2">
                        <td class="px-4 py-2.5 font-semibold text-abu-teks text-xs">{{ k.hari }}</td>
                        <td class="px-4 py-2.5 font-mono text-abu-teks text-xs">{{ fmt(k.jam_mulai) }}</td>
                        <td class="px-4 py-2.5 font-mono text-abu-teks text-xs">{{ fmt(k.jam_selesai) }}</td>
                        <td class="px-4 py-2.5 text-abu-sekunder text-xs">{{ k.keterangan ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <button type="button"
                                class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors"
                                @click="askHapus(k)">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <template #footer>
            <button type="button"
                class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors"
                @click="emit('close')">
                Tutup
            </button>
        </template>
    </FormModal>

    <ConfirmModal ref="confirmRef" message="Hapus slot ketidaktersediaan ini?" @confirm="doHapus" />
</template>
