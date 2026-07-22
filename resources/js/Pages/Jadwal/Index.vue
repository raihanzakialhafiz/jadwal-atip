<script setup>
import { ref, computed, watch } from 'vue'
import { useForm, Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import PageHeader from '@/Components/Sipenjad/PageHeader.vue'
import Badge from '@/Components/Sipenjad/Badge.vue'
import SelectInput from '@/Components/Sipenjad/SelectInput.vue'
import axios from 'axios'

const HARI_OPTIONS = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT'].map(h => ({ id: h, nama: h }))

const page    = usePage()
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin')
const isKaprodi = computed(() => page.props.auth?.user?.role === 'kaprodi')
const canGenerate = computed(() => isAdmin.value || isKaprodi.value)

const props = defineProps({
    versiJadwals:  { type: Array, default: () => [] },
    bloks:         { type: Array, default: () => [] },
    programStudis: { type: Array, default: () => [] },
    sesiJadwals:   { type: Array, default: () => [] },
    dosens:        { type: Array, default: () => [] },
    ruangans:      { type: Array, default: () => [] },
    laborans:      { type: Array, default: () => [] },
    filters: {
        type: Object,
        default: () => ({ versi_jadwal_id: '', view: 'kelas', filter_id: '' })
    },
})

const HARI_ORDER = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU']

// ── Local sub-filter ──────────────────────────────────────────────────
const localFilterId = ref(props.filters.filter_id ?? '')

const uniqueDosens = computed(() => {
    const map = new Map()
    for (const s of props.sesiJadwals) {
        if (s.dosen && !map.has(s.dosen.id)) map.set(s.dosen.id, s.dosen)
    }
    return [...map.values()].sort((a, b) => a.nama.localeCompare(b.nama))
})

const uniqueRuangans = computed(() => {
    const map = new Map()
    for (const s of props.sesiJadwals) {
        if (s.ruangan && !map.has(s.ruangan.id)) map.set(s.ruangan.id, s.ruangan)
    }
    return [...map.values()].sort((a, b) => a.kode.localeCompare(b.kode))
})

const uniqueProdi = computed(() => {
    const map = new Map()
    for (const s of props.sesiJadwals) {
        const ps = s.kelas?.program_studi
        if (ps && !map.has(ps.id)) map.set(ps.id, ps)
    }
    return [...map.values()].sort((a, b) => a.kode.localeCompare(b.kode))
})

const uniqueKelas = computed(() => {
    const map = new Map()
    for (const s of props.sesiJadwals) {
        if (s.kelas && !map.has(s.kelas.id)) map.set(s.kelas.id, s.kelas)
    }
    return [...map.values()].sort((a, b) => (a.kode ?? '').localeCompare(b.kode ?? ''))
})

const subFilterOptions = computed(() => {
    if (props.filters.view === 'dosen')   return uniqueDosens.value
    if (props.filters.view === 'ruangan') return uniqueRuangans.value
    if (props.filters.view === 'prodi')   return uniqueProdi.value
    return uniqueKelas.value
})

const subFilterLabelFn = computed(() => {
    if (props.filters.view === 'dosen')   return (d) => dosenLabel(d)
    if (props.filters.view === 'ruangan') return (r) => r.kode
    if (props.filters.view === 'prodi')   return (ps) => ps.kode + ' — ' + ps.nama
    return (k) => k.kode + ' (' + (k.program_studi?.kode ?? '—') + ')'
})

const filteredSesis = computed(() => {
    const id = localFilterId.value
    if (!id) return props.sesiJadwals
    const view = props.filters.view
    return props.sesiJadwals.filter(s => {
        if (view === 'dosen')   return String(s.dosen?.id) === String(id)
        if (view === 'ruangan') return String(s.ruangan?.id) === String(id)
        if (view === 'prodi')   return String(s.kelas?.program_studi?.id) === String(id)
        if (view === 'kelas')   return String(s.kelas?.id) === String(id)
        return true
    })
})

const jadwalByHari = computed(() => {
    const grouped = {}
    for (const sesi of filteredSesis.value) {
        if (!grouped[sesi.hari]) grouped[sesi.hari] = []
        grouped[sesi.hari].push(sesi)
    }
    return HARI_ORDER.filter(h => grouped[h]).map(h => ({
        hari: h,
        sesis: grouped[h].sort((a, b) => a.jam_mulai.localeCompare(b.jam_mulai))
    }))
})

const selectedVersi = computed(() => props.versiJadwals.find(v => v.id == props.filters.versi_jadwal_id))

const applyFilter = (updates) => {
    localFilterId.value = ''
    router.get(route('jadwal.index'), { ...props.filters, ...updates }, { preserveScroll: true, preserveState: true, replace: true })
}

const statusVariant = (s) => ({ DRAFT: 'draft', TERVALIDASI: 'tervalidasi', TERBIT: 'terbit' }[s] ?? 'default')
const formatJam = (t) => t?.substring(0, 5) ?? ''
const dosenLabel = (d) => d ? ((d.gelar ? d.gelar + ' ' : '') + d.nama) : '—'

const tabs = [
    { key: 'kelas',   label: 'Per Kelas' },
    { key: 'dosen',   label: 'Per Dosen' },
    { key: 'ruangan', label: 'Per Ruangan' },
    { key: 'prodi',   label: 'Per Prodi' },
]

// ── Sahkan / Terbitkan / Hapus ─────────────────────────────────────────
const sahkanJadwal    = (id) => useForm({}).patch(route('jadwal.sahkan', id))
const terbitkanJadwal = (id) => useForm({}).patch(route('jadwal.terbitkan', id))
const hapusVersi      = (id) => { if (confirm('Hapus versi jadwal ini?')) useForm({}).delete(route('jadwal.destroy', id)) }

// ── FR-8: Regenerasi ──────────────────────────────────────────────────
const regenerasiJadwal = (id) => {
    if (!confirm('Regenerasi jadwal ini? Sesi yang dikunci akan dipertahankan, sesi lain akan digenerate ulang.')) return
    useForm({}).patch(route('jadwal.regenerasi', id))
}

// ── Lock / Unlock ─────────────────────────────────────────────────────
const lockSesi   = (id) => useForm({}).patch(route('jadwal.sesi.lock', id))
const unlockSesi = (id) => useForm({}).patch(route('jadwal.sesi.unlock', id))

// ── FR-9: Infeasibility report ────────────────────────────────────────
const showInfeasible = ref(false)

// ── FR-7: Edit Session Modal ──────────────────────────────────────────
const editModal = ref({ open: false, sesi: null })
const editForm  = useForm({ hari: '', jam_mulai: '', jam_selesai: '', dosen_id: '', ruangan_id: '', laboran_id: '' })
const editKonflik   = ref([])
const editChecking  = ref(false)
let debounceTimer   = null

const openEditModal = (sesi) => {
    editModal.value = { open: true, sesi }
    editForm.hari        = sesi.hari
    editForm.jam_mulai   = formatJam(sesi.jam_mulai)
    editForm.jam_selesai = formatJam(sesi.jam_selesai)
    editForm.dosen_id    = sesi.dosen_id ?? ''
    editForm.ruangan_id  = sesi.ruangan_id ?? ''
    editForm.laboran_id  = sesi.laboran_id ?? ''
    editKonflik.value    = []
    editForm.clearErrors()
}

const closeEditModal = () => {
    editModal.value = { open: false, sesi: null }
    clearTimeout(debounceTimer)
}

// Dosens eligible untuk matkul yang sedang diedit
const editEligibleDosens = computed(() => {
    const sesi = editModal.value.sesi
    if (!sesi) return props.dosens
    const mkId = sesi.mata_kuliah_id
    return props.dosens.filter(d => d.mata_kuliahs?.some(mk => mk.id === mkId))
})

// Ruangans sesuai komponen (TEORI→KELAS, PRAKTIKUM→LAB)
const editEligibleRuangans = computed(() => {
    const sesi = editModal.value.sesi
    if (!sesi) return props.ruangans
    const tipe = sesi.komponen === 'PRAKTIKUM' ? 'LAB' : 'KELAS'
    const psId = sesi.kelas?.program_studi_id
    return props.ruangans.filter(r => {
        if (r.tipe !== tipe) return false
        if (r.is_eksklusif && r.program_studi_id && r.program_studi_id !== psId) return false
        return true
    })
})

// Laborans untuk ruangan yang dipilih (hanya PRAKTIKUM)
const editEligibleLaborans = computed(() => {
    const ruanganId = editForm.ruangan_id
    if (!ruanganId) return props.laborans
    return props.laborans.filter(l => l.ruangans?.some(r => r.id == ruanganId))
})

// Real-time conflict check (debounced)
const triggerKonflikCheck = () => {
    clearTimeout(debounceTimer)
    const sesi = editModal.value.sesi
    if (!sesi || !editForm.hari || !editForm.jam_mulai || !editForm.jam_selesai || !editForm.dosen_id || !editForm.ruangan_id) {
        editKonflik.value = []
        return
    }
    editChecking.value = true
    debounceTimer = setTimeout(async () => {
        try {
            const res = await axios.post(route('jadwal.sesi.cek-konflik'), {
                sesi_id:     sesi.id,
                hari:        editForm.hari,
                jam_mulai:   editForm.jam_mulai,
                jam_selesai: editForm.jam_selesai,
                dosen_id:    editForm.dosen_id,
                ruangan_id:  editForm.ruangan_id,
                laboran_id:  editForm.laboran_id || null,
            })
            editKonflik.value = res.data.konflik ?? []
        } catch {
            editKonflik.value = []
        } finally {
            editChecking.value = false
        }
    }, 450)
}

watch([() => editForm.hari, () => editForm.jam_mulai, () => editForm.jam_selesai, () => editForm.dosen_id, () => editForm.ruangan_id, () => editForm.laboran_id], triggerKonflikCheck)

const submitEdit = () => {
    const sesi = editModal.value.sesi
    if (!sesi) return
    editForm.put(route('jadwal.sesi.update', sesi.id), {
        onSuccess: () => closeEditModal(),
    })
}
</script>

<template>
    <Head title="Jadwal" />
    <AppLayout>
        <template #header><span class="text-abu-teks font-semibold text-sm">Jadwal Kuliah</span></template>

        <div class="flex flex-col lg:flex-row gap-4 min-h-[600px]">

            <!-- ═══ Sidebar: Versi Jadwal ═══ -->
            <div class="lg:w-72 flex-shrink-0">
                <div class="bg-white rounded-xl border border-garis overflow-hidden">
                    <div class="px-4 py-3 border-b border-garis flex items-center justify-between bg-biru-tint-2">
                        <h3 class="font-semibold font-heading text-abu-teks text-sm">Versi Jadwal</h3>
                        <Link v-if="canGenerate" :href="route('jadwal.generate')" class="text-xs text-biru-primary hover:underline flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            Generate
                        </Link>
                    </div>

                    <div v-if="versiJadwals.length === 0" class="py-8 text-center text-abu-sekunder text-sm px-4">
                        Belum ada jadwal. Klik Generate untuk membuat.
                    </div>

                    <div v-else class="divide-y divide-garis max-h-[calc(100vh-12rem)] overflow-y-auto">
                        <button
                            v-for="v in versiJadwals"
                            :key="v.id"
                            type="button"
                            :class="[
                                'w-full text-left px-4 py-3 transition-colors',
                                v.id == filters.versi_jadwal_id
                                    ? 'bg-biru-tint border-l-2 border-biru-primary'
                                    : 'hover:bg-biru-tint-2'
                            ]"
                            @click="applyFilter({ versi_jadwal_id: v.id })"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-abu-teks text-xs font-medium leading-snug">{{ v.nama }}</p>
                                <Badge :variant="statusVariant(v.status)" size="sm">{{ v.status }}</Badge>
                            </div>
                            <p class="text-abu-sekunder text-[10px] mt-0.5">
                                Blok {{ v.blok?.nomor }} — {{ v.blok?.semester?.jenis }}
                            </p>
                            <!-- FR-9: indikator gagal di sidebar -->
                            <p v-if="v.infeasible_details?.length" class="text-bahaya text-[10px] mt-0.5 font-medium">
                                ⚠ {{ v.infeasible_details.length }} sesi gagal dijadwalkan
                            </p>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ═══ Main: Jadwal view ═══ -->
            <div class="flex-1 min-w-0">
                <div v-if="!filters.versi_jadwal_id" class="bg-white rounded-xl border border-garis flex items-center justify-center py-24">
                    <div class="text-center">
                        <div class="w-16 h-16 rounded-full bg-biru-tint mx-auto flex items-center justify-center mb-4">
                            <svg class="w-8 h-8 text-biru-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <p class="font-semibold font-heading text-abu-teks">Pilih versi jadwal</p>
                        <p class="text-abu-sekunder text-sm mt-1">Pilih dari daftar di kiri untuk melihat jadwal.</p>
                    </div>
                </div>

                <template v-else>
                    <!-- FR-9: Infeasibility Report Banner -->
                    <div v-if="selectedVersi?.infeasible_details?.length" class="bg-red-50 border border-bahaya rounded-xl p-4 mb-4">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-bahaya font-semibold text-sm flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                {{ selectedVersi.infeasible_details.length }} Sesi Gagal Dijadwalkan
                            </h3>
                            <button type="button" @click="showInfeasible = !showInfeasible" class="text-xs text-bahaya underline">
                                {{ showInfeasible ? 'Sembunyikan' : 'Tampilkan detail' }}
                            </button>
                        </div>
                        <p class="text-xs text-red-700 mb-2">{{ selectedVersi.catatan }}</p>
                        <div v-if="showInfeasible" class="mt-2 space-y-1">
                            <div
                                v-for="(f, i) in selectedVersi.infeasible_details"
                                :key="i"
                                class="text-xs bg-white border border-bahaya/30 rounded px-3 py-1.5 flex items-center gap-3"
                            >
                                <span class="font-medium text-abu-teks">{{ f.mata_kuliah }}</span>
                                <span class="text-abu-sekunder">Kelas {{ f.kelas }}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-medium" :class="f.komponen === 'PRAKTIKUM' ? 'bg-biru-dark/10 text-biru-dark' : 'bg-biru-tint text-biru-primary'">{{ f.komponen }}</span>
                                <span class="text-abu-sekunder">Pertemuan ke-{{ f.pertemuan }}</span>
                            </div>
                        </div>
                        <p class="text-xs text-red-700 mt-2">Kemungkinan penyebab: dosen tidak terdaftar di matriks kompetensi, lab tidak tersedia, atau jam operasional tidak mencukupi. Tambahkan data yang kurang lalu regenerasi.</p>
                    </div>

                    <!-- Catatan (jika ada, bukan infeasible) -->
                    <div v-else-if="selectedVersi?.catatan && !selectedVersi?.infeasible_details?.length" class="bg-biru-tint-2 border border-garis rounded-xl px-4 py-2.5 mb-4 text-xs text-abu-sekunder">
                        {{ selectedVersi.catatan }}
                    </div>

                    <!-- Header versi -->
                    <div class="bg-white rounded-xl border border-garis p-4 mb-4 flex items-center justify-between gap-4 flex-wrap">
                        <div>
                            <h2 class="font-semibold font-heading text-abu-teks">{{ selectedVersi?.nama }}</h2>
                            <p class="text-abu-sekunder text-xs">
                                Blok {{ selectedVersi?.blok?.nomor }} — {{ selectedVersi?.blok?.semester?.jenis }} {{ selectedVersi?.blok?.semester?.tahun_akademik?.tahun }}
                                <span v-if="selectedVersi?.skor_jam_kosong != null" class="ml-2">· Skor gap: {{ selectedVersi.skor_jam_kosong }} mnt/kelas</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <Badge :variant="statusVariant(selectedVersi?.status)">{{ selectedVersi?.status }}</Badge>

                            <!-- FR-8: Regenerasi (admin/kaprodi, bukan TERBIT) -->
                            <button
                                v-if="canGenerate && selectedVersi?.status !== 'TERBIT'"
                                type="button"
                                class="px-3 py-1.5 rounded-lg bg-biru-tint text-biru-primary border border-biru-300 text-xs font-medium hover:bg-biru-tint-2 transition-colors flex items-center gap-1"
                                @click="regenerasiJadwal(selectedVersi.id)"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                Regenerasi
                            </button>

                            <!-- Sahkan -->
                            <button
                                v-if="selectedVersi?.status === 'DRAFT' && (isAdmin || page.props.auth?.user?.role === 'validator')"
                                type="button"
                                class="px-3 py-1.5 rounded-lg bg-biru-primary text-white text-xs font-medium hover:bg-biru-dark transition-colors"
                                @click="sahkanJadwal(selectedVersi.id)"
                            >Sahkan</button>

                            <!-- Terbitkan -->
                            <button
                                v-if="selectedVersi?.status === 'TERVALIDASI' && (isAdmin || page.props.auth?.user?.role === 'validator')"
                                type="button"
                                class="px-3 py-1.5 rounded-lg bg-sukses text-white text-xs font-medium hover:bg-green-800 transition-colors"
                                @click="terbitkanJadwal(selectedVersi.id)"
                            >Terbitkan</button>

                            <!-- Hapus (admin only) -->
                            <button
                                v-if="isAdmin && selectedVersi?.status !== 'TERBIT'"
                                type="button"
                                class="px-3 py-1.5 rounded-lg border border-bahaya text-bahaya text-xs hover:bg-red-50 transition-colors"
                                @click="hapusVersi(selectedVersi.id)"
                            >Hapus</button>

                            <a :href="route('jadwal.export.pdf', filters.versi_jadwal_id)" class="px-3 py-1.5 rounded-lg border border-garis text-abu-teks text-xs hover:bg-biru-tint-2 transition-colors">PDF</a>
                            <a :href="route('jadwal.export.excel', filters.versi_jadwal_id)" class="px-3 py-1.5 rounded-lg border border-garis text-abu-teks text-xs hover:bg-biru-tint-2 transition-colors">Excel</a>
                        </div>
                    </div>

                    <!-- View tabs -->
                    <div class="bg-white rounded-xl border border-garis overflow-hidden">
                        <div class="flex border-b border-garis overflow-x-auto">
                            <button
                                v-for="tab in tabs"
                                :key="tab.key"
                                type="button"
                                :class="[
                                    'flex-shrink-0 px-4 py-3 text-sm font-medium border-b-2 transition-colors',
                                    filters.view === tab.key
                                        ? 'border-biru-primary text-biru-primary'
                                        : 'border-transparent text-abu-sekunder hover:text-abu-teks'
                                ]"
                                @click="applyFilter({ view: tab.key, filter_id: '' })"
                            >{{ tab.label }}</button>
                        </div>

                        <!-- Sub-filter -->
                        <div v-if="sesiJadwals.length > 0" class="px-4 py-2.5 border-b border-garis bg-biru-tint-2 flex items-center gap-3">
                            <span class="text-xs text-abu-sekunder flex-shrink-0">Filter:</span>
                            <div class="flex-1 max-w-xs">
                                <SelectInput
                                    v-model="localFilterId"
                                    :options="subFilterOptions"
                                    value-key="id"
                                    :label-fn="subFilterLabelFn"
                                    placeholder="— Semua —"
                                    :searchable="subFilterOptions.length > 8"
                                />
                            </div>
                            <span class="text-[10px] text-abu-sekunder">{{ filteredSesis.length }} sesi</span>
                        </div>

                        <!-- Empty state -->
                        <div v-if="sesiJadwals.length === 0" class="py-16 text-center">
                            <p class="text-abu-sekunder text-sm">Jadwal kosong untuk versi ini.</p>
                            <p v-if="canGenerate && selectedVersi?.status === 'DRAFT'" class="text-xs text-abu-sekunder mt-1">
                                Klik <strong>Regenerasi</strong> di atas untuk menjalankan engine.
                            </p>
                        </div>

                        <!-- Jadwal per hari -->
                        <div v-else>
                            <div v-for="group in jadwalByHari" :key="group.hari" class="border-b border-garis last:border-0">
                                <div class="bg-biru-tint px-4 py-2">
                                    <h4 class="text-biru-primary font-semibold text-xs">{{ group.hari }}</h4>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs">
                                        <tbody>
                                            <tr
                                                v-for="sesi in group.sesis"
                                                :key="sesi.id"
                                                :class="[
                                                    'border-t border-garis hover:bg-biru-tint-2 transition-colors',
                                                    sesi.is_locked ? 'bg-biru-tint/40' : '',
                                                ]"
                                            >
                                                <td class="px-4 py-2.5 w-28 font-mono whitespace-nowrap text-abu-teks">
                                                    {{ formatJam(sesi.jam_mulai) }}–{{ formatJam(sesi.jam_selesai) }}
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <div class="font-medium text-abu-teks">{{ sesi.mata_kuliah?.nama }}</div>
                                                    <span :class="['inline-block mt-0.5 text-[10px] font-medium px-1.5 py-0.5 rounded', sesi.komponen === 'PRAKTIKUM' ? 'bg-biru-dark/10 text-biru-dark' : 'bg-biru-tint text-biru-primary']">
                                                        {{ sesi.komponen }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-2.5 w-16 text-center font-semibold text-abu-teks">{{ sesi.kelas?.kode }}</td>
                                                <td class="px-4 py-2.5 text-abu-sekunder">{{ dosenLabel(sesi.dosen) }}</td>
                                                <td class="px-4 py-2.5 text-abu-sekunder">{{ sesi.laboran?.nama ?? '—' }}</td>
                                                <td class="px-4 py-2.5 font-medium text-abu-teks">{{ sesi.ruangan?.kode ?? '—' }}</td>
                                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                                    <!-- FR-7: Edit button (jika belum terbit) -->
                                                    <button
                                                        v-if="selectedVersi?.status !== 'TERBIT' && !sesi.is_locked"
                                                        type="button"
                                                        class="p-1 rounded text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint transition-colors mr-0.5"
                                                        title="Edit sesi"
                                                        @click="openEditModal(sesi)"
                                                    >
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                                    </button>
                                                    <!-- Lock / Unlock -->
                                                    <button
                                                        v-if="sesi.is_locked"
                                                        type="button"
                                                        class="p-1 rounded text-peringatan hover:bg-orange-50 transition-colors"
                                                        title="Buka kunci"
                                                        @click="unlockSesi(sesi.id)"
                                                    >
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" /></svg>
                                                    </button>
                                                    <button
                                                        v-else
                                                        type="button"
                                                        class="p-1 rounded text-abu-sekunder hover:text-biru-primary hover:bg-biru-tint transition-colors"
                                                        title="Kunci sesi"
                                                        @click="lockSesi(sesi.id)"
                                                    >
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- ═══ FR-7: Edit Sesi Modal ═══ -->
        <Teleport to="body">
            <div v-if="editModal.open" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/40" @click="closeEditModal" />
                <div class="relative bg-white rounded-xl shadow-xl w-full max-w-lg">
                    <div class="px-6 py-4 border-b border-garis flex items-center justify-between">
                        <div>
                            <h3 class="font-semibold font-heading text-abu-teks">Edit Sesi Jadwal</h3>
                            <p class="text-xs text-abu-sekunder mt-0.5">
                                {{ editModal.sesi?.mata_kuliah?.nama }} · {{ editModal.sesi?.komponen }} · Kelas {{ editModal.sesi?.kelas?.kode }}
                            </p>
                        </div>
                        <button type="button" @click="closeEditModal" class="text-abu-sekunder hover:text-abu-teks">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form @submit.prevent="submitEdit" class="px-6 py-4 space-y-4">
                        <!-- Hari -->
                        <div>
                            <label class="block text-xs font-medium text-abu-teks mb-1">Hari</label>
                            <SelectInput
                                v-model="editForm.hari"
                                :options="HARI_OPTIONS"
                                value-key="id"
                                label-key="nama"
                                placeholder="— Pilih Hari —"
                            />
                            <p v-if="editForm.errors.hari" class="text-bahaya text-xs mt-1">{{ editForm.errors.hari }}</p>
                        </div>

                        <!-- Jam -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-abu-teks mb-1">Jam Mulai</label>
                                <input v-model="editForm.jam_mulai" type="time" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                                <p v-if="editForm.errors.jam_mulai" class="text-bahaya text-xs mt-1">{{ editForm.errors.jam_mulai }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-abu-teks mb-1">Jam Selesai</label>
                                <input v-model="editForm.jam_selesai" type="time" class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary" />
                                <p v-if="editForm.errors.jam_selesai" class="text-bahaya text-xs mt-1">{{ editForm.errors.jam_selesai }}</p>
                            </div>
                        </div>

                        <!-- Dosen -->
                        <div>
                            <label class="block text-xs font-medium text-abu-teks mb-1">Dosen</label>
                            <SelectInput
                                v-model="editForm.dosen_id"
                                :options="editEligibleDosens"
                                value-key="id"
                                :label-fn="d => dosenLabel(d)"
                                placeholder="— Pilih Dosen —"
                                :searchable="true"
                            />
                            <p v-if="editForm.errors.dosen_id" class="text-bahaya text-xs mt-1">{{ editForm.errors.dosen_id }}</p>
                            <p v-if="editEligibleDosens.length === 0" class="text-peringatan text-xs mt-1">Tidak ada dosen kompeten terdaftar. Lengkapi matriks kompetensi.</p>
                        </div>

                        <!-- Ruangan -->
                        <div>
                            <label class="block text-xs font-medium text-abu-teks mb-1">
                                Ruangan
                                <span class="text-abu-sekunder font-normal">({{ editModal.sesi?.komponen === 'PRAKTIKUM' ? 'Lab' : 'Kelas' }})</span>
                            </label>
                            <SelectInput
                                v-model="editForm.ruangan_id"
                                :options="editEligibleRuangans"
                                value-key="id"
                                :label-fn="r => r.kode + ' (kap. ' + r.kapasitas + ')'"
                                placeholder="— Pilih Ruangan —"
                            />
                            <p v-if="editForm.errors.ruangan_id" class="text-bahaya text-xs mt-1">{{ editForm.errors.ruangan_id }}</p>
                        </div>

                        <!-- Laboran (hanya PRAKTIKUM) -->
                        <div v-if="editModal.sesi?.komponen === 'PRAKTIKUM'">
                            <label class="block text-xs font-medium text-abu-teks mb-1">Laboran</label>
                            <SelectInput
                                v-model="editForm.laboran_id"
                                :options="editEligibleLaborans"
                                value-key="id"
                                label-key="nama"
                                placeholder="— Tanpa Laboran —"
                            />
                        </div>

                        <!-- Conflict indicator -->
                        <div v-if="editChecking" class="text-xs text-abu-sekunder flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 animate-spin text-biru-primary" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                            Memeriksa konflik…
                        </div>
                        <div v-else-if="editKonflik.length > 0" class="rounded-lg bg-red-50 border border-bahaya/50 p-3 space-y-1">
                            <p class="text-xs font-semibold text-bahaya">Konflik terdeteksi:</p>
                            <p v-for="(k, i) in editKonflik" :key="i" class="text-xs text-bahaya">· {{ k }}</p>
                        </div>
                        <div v-else-if="editForm.dosen_id && editForm.ruangan_id && editForm.jam_mulai && editForm.jam_selesai" class="text-xs text-sukses flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            Tidak ada konflik
                        </div>

                        <div class="flex justify-end gap-3 pt-2">
                            <button type="button" @click="closeEditModal" class="px-4 py-2 rounded-lg border border-garis text-abu-teks text-sm hover:bg-biru-tint-2 transition-colors">Batal</button>
                            <button
                                type="submit"
                                :disabled="editForm.processing || editKonflik.length > 0"
                                class="px-4 py-2 rounded-lg bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                {{ editForm.processing ? 'Menyimpan…' : 'Simpan Perubahan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
