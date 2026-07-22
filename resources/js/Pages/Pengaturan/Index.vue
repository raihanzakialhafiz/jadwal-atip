<script setup>
import { ref } from 'vue'
import { useForm, Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import Badge        from '@/Components/Sipenjad/Badge.vue'
import SelectInput  from '@/Components/Sipenjad/SelectInput.vue'

const props = defineProps({
    activeTab:         { type: String, default: 'aturan-waktu' },
    aturanWaktu:       { type: Array, default: () => [] },
    blokirWaktu:       { type: Array, default: () => [] },
    aturanDurasi:      { type: Array, default: () => [] },
    pengaturanDokumen: { type: Object, default: () => ({}) },
    pengaturanBobot:   { type: Array, default: () => [] },
})

const tabs = [
    { key: 'aturan-waktu',        label: 'Aturan Waktu',        routeName: 'aturan-waktu.index' },
    { key: 'aturan-durasi',       label: 'Aturan Durasi',       routeName: 'aturan-durasi.index' },
    { key: 'pengaturan-dokumen',  label: 'Pengaturan Dokumen',  routeName: 'pengaturan-dokumen.index' },
    { key: 'pengaturan-bobot',    label: 'Bobot Constraint',    routeName: 'pengaturan-bobot.index' },
]

// ── Aturan Waktu form ────────────────────────────────────────────────
const saveWaktu = (aw) => {
    useForm({ jam_buka: aw.jam_buka, jam_tutup: aw.jam_tutup, granularitas_menit: aw.granularitas_menit, is_aktif: aw.is_aktif })
        .put(route('aturan-waktu.update', aw.id))
}

// ── Blokir Waktu ─────────────────────────────────────────────────────
const showBlokirForm = ref(false)
const blokirForm = useForm({ hari: 'JUMAT', jam_mulai: '12:00', jam_selesai: '13:30', keterangan: 'Salat Jumat' })
const saveBlokirWaktu = () => {
    blokirForm.post(route('blokir-waktu.store'), { onSuccess: () => { showBlokirForm.value = false; blokirForm.reset() } })
}
const hapusBlokirWaktu = (id) => useForm({}).delete(route('blokir-waktu.destroy', id))

// ── Aturan Durasi ─────────────────────────────────────────────────────
const saveAturanDurasi = (ad) => {
    useForm({ menit_per_sks: ad.menit_per_sks, pembulatan_menit: ad.pembulatan_menit })
        .put(route('aturan-durasi.update', ad.id))
}

// ── Pengaturan Dokumen ────────────────────────────────────────────────
const parseBaKop = (raw) => {
    if (!raw) return ''
    try { return Array.isArray(raw) ? raw.join('\n') : JSON.parse(raw).join('\n') } catch { return raw }
}
const dokumenForm = useForm({
    baris_kop:      parseBaKop(props.pengaturanDokumen?.baris_kop),
    logo:           null,
    template_judul: props.pengaturanDokumen?.template_judul ?? '',
    jabatan_ttd:    props.pengaturanDokumen?.jabatan_ttd ?? '',
    nama_ttd:       props.pengaturanDokumen?.nama_ttd ?? '',
    nip_ttd:        props.pengaturanDokumen?.nip_ttd ?? '',
    kota:           props.pengaturanDokumen?.kota ?? '',
    tanggal_teks:   props.pengaturanDokumen?.tanggal_teks ?? '',
})
const saveDokumen = () => dokumenForm.post(route('pengaturan-dokumen.update'), { forceFormData: true })

// ── Pengaturan Bobot ──────────────────────────────────────────────────
const saveBobot = (pb) => {
    useForm({ bobot: pb.bobot, aktif: pb.aktif })
        .put(route('pengaturan-bobot.update', pb.id))
}

const HARI_LIST = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU', 'MINGGU']
</script>

<template>
    <Head title="Pengaturan" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Pengaturan Sistem</span></template>

        <PageHeader title="Pengaturan Sistem" description="Konfigurasi aturan waktu, durasi, blokir waktu, dan template dokumen ekspor." />

        <!-- ── Tab Navigation ── -->
        <div class="mb-6 border-b border-garis">
            <nav class="flex gap-0 -mb-px overflow-x-auto">
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="route(tab.routeName)"
                    :class="[
                        'px-5 py-3 text-sm font-medium whitespace-nowrap border-b-2 transition-colors',
                        activeTab === tab.key
                            ? 'border-biru-primary text-biru-primary bg-biru-tint/30'
                            : 'border-transparent text-abu-sekunder hover:text-abu-teks hover:border-garis',
                    ]"
                >{{ tab.label }}</Link>
            </nav>
        </div>

        <!-- ── TAB: Aturan Waktu ── -->
        <div v-if="activeTab === 'aturan-waktu'" class="space-y-6">

            <!-- Aturan Waktu Global -->
            <section class="bg-white rounded-xl border border-garis overflow-hidden">
                <div class="px-5 py-4 border-b border-garis bg-biru-tint-2">
                    <h2 class="font-semibold font-heading text-abu-teks text-sm">Aturan Waktu Global (Jam Operasional)</h2>
                    <p class="text-abu-sekunder text-xs mt-0.5">Tentukan jam buka & tutup tiap hari. Sesi jadwal harus dalam rentang ini (HC-7).</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-biru-tint">
                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Hari</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Jam Buka</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Jam Tutup</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold text-biru-primary">Granularitas (menit)</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold text-biru-primary">Aktif</th>
                                <th class="px-4 py-2.5 text-right text-xs font-semibold text-biru-primary">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="aturanWaktu.length === 0">
                                <td colspan="6" class="py-8 text-center text-abu-sekunder text-sm">Belum ada aturan waktu. Seed data default diperlukan.</td>
                            </tr>
                            <tr v-for="(aw, idx) in aturanWaktu" :key="aw.id" :class="['border-t border-garis', idx % 2 ? 'bg-biru-tint/20' : '']">
                                <td class="px-4 py-2 font-semibold text-abu-teks text-xs">{{ aw.hari }}</td>
                                <td class="px-4 py-2">
                                    <input v-model="aw.jam_buka" type="time" class="rounded-lg border-garis text-sm w-28 focus:border-biru-primary focus:ring-biru-primary" />
                                </td>
                                <td class="px-4 py-2">
                                    <input v-model="aw.jam_tutup" type="time" class="rounded-lg border-garis text-sm w-28 focus:border-biru-primary focus:ring-biru-primary" />
                                </td>
                                <td class="px-4 py-2 text-center">
                                    <input v-model.number="aw.granularitas_menit" type="number" min="5" max="60" step="5" class="rounded-lg border-garis text-sm w-20 text-center focus:border-biru-primary focus:ring-biru-primary" />
                                </td>
                                <td class="px-4 py-2 text-center">
                                    <input v-model="aw.is_aktif" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                                </td>
                                <td class="px-4 py-2 text-right">
                                    <button type="button" class="text-xs px-3 py-1 rounded-lg bg-biru-primary text-white hover:bg-biru-dark transition-colors" @click="saveWaktu(aw)">Simpan</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Blokir Waktu -->
            <section class="bg-white rounded-xl border border-garis overflow-hidden">
                <div class="px-5 py-4 border-b border-garis bg-biru-tint-2 flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold font-heading text-abu-teks text-sm">Blokir Waktu</h2>
                        <p class="text-abu-sekunder text-xs mt-0.5">Jam yang tidak boleh diisi sesi (mis. istirahat, salat Jumat — HC-8).</p>
                    </div>
                    <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-biru-primary text-white text-xs font-medium hover:bg-biru-dark transition-colors" @click="showBlokirForm = !showBlokirForm">
                        + Tambah
                    </button>
                </div>

                <div v-if="showBlokirForm" class="px-5 py-4 border-b border-garis bg-biru-tint-2/50">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div>
                            <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Hari</label>
                            <SelectInput
                                v-model="blokirForm.hari"
                                :options="HARI_LIST"
                            />
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Jam Mulai</label>
                            <input v-model="blokirForm.jam_mulai" type="time" class="rounded-lg border-garis text-sm w-28 focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Jam Selesai</label>
                            <input v-model="blokirForm.jam_selesai" type="time" class="rounded-lg border-garis text-sm w-28 focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                        <div class="flex-1 min-w-32">
                            <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Keterangan</label>
                            <input v-model="blokirForm.keterangan" type="text" placeholder="mis. Salat Jumat" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                        <button type="button" class="px-3 py-2 rounded-lg bg-biru-primary text-white text-sm hover:bg-biru-dark transition-colors" @click="saveBlokirWaktu">Simpan</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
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
                            <tr v-if="blokirWaktu.length === 0">
                                <td colspan="5" class="py-6 text-center text-abu-sekunder text-sm">Belum ada blokir waktu.</td>
                            </tr>
                            <tr v-for="bw in blokirWaktu" :key="bw.id" class="border-t border-garis hover:bg-biru-tint-2">
                                <td class="px-4 py-2.5 font-semibold text-abu-teks text-xs">{{ bw.hari }}</td>
                                <td class="px-4 py-2.5 text-abu-teks font-mono text-xs">{{ bw.jam_mulai?.substring(0,5) }}</td>
                                <td class="px-4 py-2.5 text-abu-teks font-mono text-xs">{{ bw.jam_selesai?.substring(0,5) }}</td>
                                <td class="px-4 py-2.5 text-abu-sekunder text-xs">{{ bw.keterangan ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <button type="button" class="p-1.5 rounded-lg text-abu-sekunder hover:text-bahaya hover:bg-red-50 transition-colors" @click="hapusBlokirWaktu(bw.id)">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- ── TAB: Aturan Durasi ── -->
        <div v-else-if="activeTab === 'aturan-durasi'">
            <section class="bg-white rounded-xl border border-garis overflow-hidden">
                <div class="px-5 py-4 border-b border-garis bg-biru-tint-2">
                    <h2 class="font-semibold font-heading text-abu-teks text-sm">Aturan Durasi</h2>
                    <p class="text-abu-sekunder text-xs mt-0.5">Default menit per SKS untuk menghitung durasi sesi (HC-9).</p>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div v-if="aturanDurasi.length === 0" class="col-span-2 py-8 text-center text-abu-sekunder text-sm">
                        Belum ada aturan durasi.
                    </div>
                    <div v-for="ad in aturanDurasi" :key="ad.id" class="border border-garis rounded-xl p-4">
                        <div class="flex items-center justify-between mb-3">
                            <Badge :variant="ad.tipe === 'TEORI' ? 'biru' : 'abu'">{{ ad.tipe }}</Badge>
                        </div>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Menit per SKS</label>
                                <input v-model.number="ad.menit_per_sks" type="number" min="30" max="200" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-medium text-abu-sekunder mb-1">Pembulatan (menit)</label>
                                <input v-model.number="ad.pembulatan_menit" type="number" min="5" max="60" step="5" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                            </div>
                            <button type="button" class="w-full py-1.5 rounded-lg bg-biru-primary text-white text-sm hover:bg-biru-dark transition-colors" @click="saveAturanDurasi(ad)">Simpan</button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ── TAB: Pengaturan Dokumen ── -->
        <div v-else-if="activeTab === 'pengaturan-dokumen'">
            <section class="bg-white rounded-xl border border-garis overflow-hidden">
                <div class="px-5 py-4 border-b border-garis bg-biru-tint-2">
                    <h2 class="font-semibold font-heading text-abu-teks text-sm">Pengaturan Dokumen (Kop & Tanda Tangan)</h2>
                    <p class="text-abu-sekunder text-xs mt-0.5">Digunakan saat ekspor PDF/Excel (FR-12, FR-16).</p>
                </div>
                <form @submit.prevent="saveDokumen" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Baris Kop (satu baris per baris teks)</label>
                        <textarea
                            v-model="dokumenForm.baris_kop"
                            rows="4"
                            placeholder="KEMENTERIAN PERINDUSTRIAN RI&#10;BADAN PENGEMBANGAN SUMBER DAYA MANUSIA INDUSTRI&#10;POLITEKNIK ATI PADANG&#10;Jl. Bungo Pasang Tabing, Padang 25171"
                            class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary font-mono"
                        />
                        <p class="text-[10px] text-abu-sekunder mt-1">Setiap baris akan muncul sebagai satu baris pada kop dokumen ekspor.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Logo Institusi</label>
                        <div class="flex items-center gap-4">
                            <div v-if="pengaturanDokumen?.path_logo" class="w-16 h-16 border border-garis rounded-lg overflow-hidden flex items-center justify-center bg-biru-tint-2 flex-shrink-0">
                                <img :src="'/' + pengaturanDokumen.path_logo" alt="Logo" class="max-w-full max-h-full object-contain" />
                            </div>
                            <div v-else class="w-16 h-16 border border-dashed border-garis rounded-lg flex items-center justify-center bg-biru-tint-2 flex-shrink-0">
                                <svg class="w-6 h-6 text-biru-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="flex-1">
                                <input type="file" accept="image/*" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" @change="e => dokumenForm.logo = e.target.files[0]" />
                                <p class="text-[10px] text-abu-sekunder mt-1">Format: PNG/JPG, maks. 2MB.</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Judul Dokumen</label>
                        <input v-model="dokumenForm.template_judul" type="text" placeholder="Jadwal Kuliah Blok [I/II] Semester [Ganjil/Genap] TA [tahun]" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Jabatan Penandatangan</label>
                            <input v-model="dokumenForm.jabatan_ttd" type="text" placeholder="mis. Pembantu Direktur I" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Nama Penandatangan</label>
                            <input v-model="dokumenForm.nama_ttd" type="text" placeholder="mis. Dr. Harmiwati NH, M.T." class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-abu-sekunder mb-1.5">NIP</label>
                            <input v-model="dokumenForm.nip_ttd" type="text" placeholder="mis. 197001012000032001" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Kota</label>
                            <input v-model="dokumenForm.kota" type="text" placeholder="Padang" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-abu-sekunder mb-1.5">Teks Tanggal</label>
                            <input v-model="dokumenForm.tanggal_teks" type="text" placeholder="mis. Juni 2026" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                        </div>
                    </div>
                    <div class="pt-2">
                        <button type="submit" class="px-5 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors" :disabled="dokumenForm.processing">
                            {{ dokumenForm.processing ? 'Menyimpan…' : 'Simpan Pengaturan Dokumen' }}
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <!-- ── TAB: Bobot Constraint ── -->
        <div v-else-if="activeTab === 'pengaturan-bobot'">
            <section class="bg-white rounded-xl border border-garis overflow-hidden">
                <div class="px-5 py-4 border-b border-garis bg-biru-tint-2">
                    <h2 class="font-semibold font-heading text-abu-teks text-sm">Bobot Soft Constraint</h2>
                    <p class="text-abu-sekunder text-xs mt-0.5">Atur bobot dan aktifkan/nonaktifkan tiap soft constraint yang digunakan engine penjadwalan.</p>
                </div>
                <div v-if="pengaturanBobot.length === 0" class="py-8 text-center text-abu-sekunder text-sm">
                    Belum ada konfigurasi bobot.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-biru-tint">
                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary w-24">Kode</th>
                                <th class="px-4 py-2.5 text-left text-xs font-semibold text-biru-primary">Label</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold text-biru-primary w-28">Bobot (0–100)</th>
                                <th class="px-4 py-2.5 text-center text-xs font-semibold text-biru-primary w-20">Aktif</th>
                                <th class="px-4 py-2.5 text-right text-xs font-semibold text-biru-primary w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(pb, idx) in pengaturanBobot" :key="pb.id" :class="['border-t border-garis', idx % 2 ? 'bg-biru-tint/20' : '']">
                                <td class="px-4 py-2 font-mono text-xs text-biru-dark font-semibold">{{ pb.kode_constraint }}</td>
                                <td class="px-4 py-2 text-abu-teks text-xs">{{ pb.label }}</td>
                                <td class="px-4 py-2 text-center">
                                    <input v-model.number="pb.bobot" type="number" min="0" max="100" class="rounded-lg border-garis text-sm w-20 text-center focus:border-biru-primary focus:ring-biru-primary" />
                                </td>
                                <td class="px-4 py-2 text-center">
                                    <input v-model="pb.aktif" type="checkbox" class="rounded border-garis text-biru-primary focus:ring-biru-primary" />
                                </td>
                                <td class="px-4 py-2 text-right">
                                    <button type="button" class="text-xs px-3 py-1 rounded-lg bg-biru-primary text-white hover:bg-biru-dark transition-colors" @click="saveBobot(pb)">Simpan</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
