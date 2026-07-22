<script setup>
import { ref, computed, watch } from 'vue'
import { router, Head } from '@inertiajs/vue3'
import PublicLayout from '@/Layouts/PublicLayout.vue'
import SelectInput  from '@/Components/Sipenjad/SelectInput.vue'

const props = defineProps({
    programStudis:  { type: Array, default: () => [] },
    tahunAkademiks: { type: Array, default: () => [] },
    semesters:      { type: Array, default: () => [] },
    bloks:          { type: Array, default: () => [] },
    jadwal:         { type: Array, default: () => [] },
    filters: {
        type: Object,
        default: () => ({
            program_studi_id: '', tahun_akademik_id: '',
            semester_id: '', blok_id: '', semester_kelas: '',
        }),
    },
})

const form = ref({ ...props.filters })

// ── Derived state ─────────────────────────────────────────────────────
const selectedSemester = computed(() =>
    props.semesters.find(s => String(s.id) === String(form.value.semester_id)) ?? null
)

// semester kelas options: 1,3,5,7 for GANJIL; 2,4,6,8 for GENAP
const semesterKelasOptions = computed(() => {
    if (!selectedSemester.value) return []
    return selectedSemester.value.jenis === 'GANJIL'
        ? [1, 3, 5, 7]
        : [2, 4, 6, 8]
})

const selectedBlok = computed(() =>
    props.bloks.find(b => String(b.id) === String(form.value.blok_id)) ?? null
)
const selectedProdi = computed(() =>
    props.programStudis.find(p => String(p.id) === String(form.value.program_studi_id)) ?? null
)
const selectedTA = computed(() =>
    props.tahunAkademiks.find(t => String(t.id) === String(form.value.tahun_akademik_id)) ?? null
)

const isFiltered = computed(() =>
    form.value.program_studi_id && form.value.tahun_akademik_id &&
    form.value.semester_id && form.value.blok_id
)

// ── Filter watches ────────────────────────────────────────────────────
const applyFilter = () => {
    const params = Object.fromEntries(
        Object.entries(form.value).filter(([, v]) => v !== '' && v !== null && v !== undefined)
    )
    router.get(route('jadwal.publik'), params, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        onSuccess: () => {
            // Bersihkan query params dari URL — tampilkan hanya /jadwal
            window.history.replaceState(window.history.state, '', route('jadwal.publik'))
        },
    })
}

watch(() => form.value.tahun_akademik_id, () => {
    form.value.semester_id    = ''
    form.value.semester_kelas = ''
    form.value.blok_id        = ''
    applyFilter()
})
watch(() => form.value.semester_id, () => {
    form.value.semester_kelas = ''
    form.value.blok_id        = ''
    applyFilter()
})
// semester_kelas dan blok sejajar — tidak saling mereset
watch(() => form.value.semester_kelas, applyFilter)
watch(() => form.value.blok_id, applyFilter)
watch(() => form.value.program_studi_id, applyFilter)

// ── Jadwal grouping ───────────────────────────────────────────────────
const HARI_ORDER = ['SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU']
const jadwalByHari = computed(() => {
    const grouped = {}
    for (const sesi of props.jadwal) {
        if (!grouped[sesi.hari]) grouped[sesi.hari] = []
        grouped[sesi.hari].push(sesi)
    }
    return HARI_ORDER
        .filter(h => grouped[h])
        .map(h => ({
            hari: h,
            sesis: grouped[h].sort((a, b) => a.jam_mulai.localeCompare(b.jam_mulai)),
        }))
})

const totalSesi = computed(() => props.jadwal.length)

const printPage = () => window.print()
const formatJam = (t) => t?.substring(0, 5) ?? ''

// ── Context subtitle for hero ─────────────────────────────────────────
const contextLabel = computed(() => {
    if (!isFiltered.value) return null
    const parts = []
    if (selectedTA.value) parts.push(`TA ${selectedTA.value.tahun}`)
    if (selectedSemester.value) parts.push(`Sem. ${selectedSemester.value.jenis.charAt(0) + selectedSemester.value.jenis.slice(1).toLowerCase()}`)
    if (selectedBlok.value) parts.push(`Blok ${selectedBlok.value.nomor}`)
    if (selectedProdi.value) parts.push(selectedProdi.value.kode)
    if (form.value.semester_kelas) parts.push(`Semester ${form.value.semester_kelas}`)
    return parts.join(' · ')
})
</script>

<template>
    <Head title="Jadwal Kuliah — SIPENJAD" />
    <PublicLayout>

        <!-- ── HERO ─────────────────────────────────────────────────── -->
        <div class="bg-gradient-to-br from-biru-primary via-biru-dark to-blue-900 text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 bg-white/15 rounded-full px-3 py-1 text-xs font-medium mb-3">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-300 animate-pulse"></span>
                            Jadwal Publik
                        </div>
                        <h1 class="text-2xl sm:text-3xl font-bold font-heading leading-tight">
                            Jadwal Kuliah
                        </h1>
                        <p class="text-blue-200 text-sm mt-1.5">
                            Politeknik ATI Padang — Kementerian Perindustrian RI
                        </p>
                        <p v-if="contextLabel" class="mt-2 text-xs text-blue-100 bg-white/10 rounded-full px-3 py-1 inline-block">
                            {{ contextLabel }}
                        </p>
                    </div>
                    <div v-if="isFiltered && totalSesi > 0" class="flex items-center gap-6 text-center">
                        <div>
                            <div class="text-2xl font-bold">{{ totalSesi }}</div>
                            <div class="text-blue-200 text-xs mt-0.5">Sesi Jadwal</div>
                        </div>
                        <div>
                            <div class="text-2xl font-bold">{{ jadwalByHari.length }}</div>
                            <div class="text-blue-200 text-xs mt-0.5">Hari Aktif</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-5 pb-12">

            <!-- ── FILTER CARD ──────────────────────────────────────── -->
            <div class="bg-white rounded-2xl shadow-lg border border-garis/50 p-5 mb-8">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-7 h-7 rounded-lg bg-biru-tint flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-biru-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                    </div>
                    <span class="text-sm font-semibold text-abu-teks">Filter Jadwal</span>
                    <span class="text-xs text-abu-sekunder ml-1">— Pilih filter secara berurutan</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">

                    <!-- Prodi -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-semibold text-abu-sekunder uppercase tracking-wide">Program Studi</label>
                        <SelectInput
                            v-model="form.program_studi_id"
                            :options="programStudis"
                            value-key="id"
                            :label-fn="ps => ps.kode + ' — ' + ps.nama"
                            placeholder="Semua Prodi"
                        />
                    </div>

                    <!-- Tahun Akademik -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-semibold text-abu-sekunder uppercase tracking-wide">Tahun Akademik</label>
                        <SelectInput
                            v-model="form.tahun_akademik_id"
                            :options="tahunAkademiks"
                            value-key="id"
                            label-key="tahun"
                            placeholder="— Pilih Tahun —"
                        />
                    </div>

                    <!-- Semester -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-semibold text-abu-sekunder uppercase tracking-wide">Semester</label>
                        <SelectInput
                            v-model="form.semester_id"
                            :disabled="!form.tahun_akademik_id"
                            :options="semesters"
                            value-key="id"
                            :label-fn="s => s.jenis.charAt(0) + s.jenis.slice(1).toLowerCase()"
                            placeholder="— Pilih —"
                        />
                    </div>

                    <!-- Semester Kelas -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-semibold text-abu-sekunder uppercase tracking-wide">Semester Kelas</label>
                        <SelectInput
                            v-model="form.semester_kelas"
                            :disabled="!form.semester_id || semesterKelasOptions.length === 0"
                            :options="semesterKelasOptions"
                            :label-fn="sk => 'Semester ' + sk"
                            placeholder="Semua Semester"
                        />
                    </div>

                    <!-- Blok -->
                    <div class="space-y-1">
                        <label class="text-[10px] font-semibold text-abu-sekunder uppercase tracking-wide">Blok</label>
                        <SelectInput
                            v-model="form.blok_id"
                            :disabled="!form.semester_id"
                            :options="bloks"
                            value-key="id"
                            :label-fn="b => 'Blok ' + b.nomor"
                            placeholder="— Pilih —"
                        />
                    </div>
                </div>

                <!-- Active filter pills -->
                <div v-if="isFiltered" class="mt-4 flex flex-wrap gap-2">
                    <span v-if="selectedProdi" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-biru-tint text-biru-dark text-xs font-medium">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        {{ selectedProdi.kode }}
                    </span>
                    <span v-if="selectedTA" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-biru-tint text-biru-dark text-xs font-medium">
                        TA {{ selectedTA.tahun }}
                    </span>
                    <span v-if="selectedSemester" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-biru-tint text-biru-dark text-xs font-medium">
                        Sem. {{ selectedSemester.jenis.charAt(0) + selectedSemester.jenis.slice(1).toLowerCase() }}
                    </span>
                    <span v-if="selectedBlok" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-biru-tint text-biru-dark text-xs font-medium">
                        Blok {{ selectedBlok.nomor }}
                    </span>
                    <span v-if="form.semester_kelas" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-medium">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                        Semester {{ form.semester_kelas }}
                    </span>
                </div>
            </div>

            <!-- ── EMPTY STATE: no filter ───────────────────────────── -->
            <div v-if="!isFiltered" class="bg-white rounded-2xl border border-garis shadow-sm py-20 text-center">
                <div class="w-20 h-20 rounded-full bg-gradient-to-br from-biru-tint to-blue-100 mx-auto flex items-center justify-center mb-5">
                    <svg class="w-10 h-10 text-biru-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="font-bold font-heading text-abu-teks text-lg">Pilih Filter Terlebih Dahulu</h3>
                <p class="text-abu-sekunder text-sm mt-2 max-w-sm mx-auto">
                    Lengkapi filter Tahun Akademik, Semester, dan Blok untuk menampilkan jadwal kuliah.
                </p>
                <div class="mt-6 flex items-center justify-center gap-3 text-xs text-abu-sekunder">
                    <span class="flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-biru-primary text-white flex items-center justify-center text-[10px] font-bold">1</span>
                        Tahun Akademik
                    </span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    <span class="flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-biru-primary text-white flex items-center justify-center text-[10px] font-bold">2</span>
                        Semester
                    </span>
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                    <span class="flex items-center gap-1.5">
                        <span class="w-5 h-5 rounded-full bg-biru-primary text-white flex items-center justify-center text-[10px] font-bold">3</span>
                        Blok
                    </span>
                </div>
            </div>

            <!-- ── EMPTY STATE: filtered but no data ───────────────── -->
            <div v-else-if="jadwal.length === 0" class="bg-white rounded-2xl border border-garis shadow-sm py-20 text-center">
                <div class="w-20 h-20 rounded-full bg-orange-50 mx-auto flex items-center justify-center mb-5">
                    <svg class="w-10 h-10 text-peringatan" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="font-bold font-heading text-abu-teks text-lg">Jadwal Belum Tersedia</h3>
                <p class="text-abu-sekunder text-sm mt-2">
                    Jadwal untuk pilihan ini belum diterbitkan atau belum ada data.<br>Silakan cek kembali nanti.
                </p>
            </div>

            <!-- ── JADWAL RESULT ─────────────────────────────────────── -->
            <template v-else>

                <!-- Toolbar -->
                <div class="flex items-center justify-between mb-5 print:hidden">
                    <div class="flex items-center gap-3">
                        <div class="bg-white rounded-xl border border-garis px-4 py-2 flex items-center gap-2 shadow-sm">
                            <svg class="w-4 h-4 text-biru-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span class="text-sm text-abu-teks">
                                <span class="font-bold text-biru-primary">{{ totalSesi }}</span> sesi
                                <span class="text-abu-sekunder ml-1">· {{ jadwalByHari.length }} hari</span>
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            v-if="filters.blok_id"
                            :href="route('jadwal.export.pdf', filters.blok_id)"
                            target="_blank"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-garis bg-white text-abu-teks text-sm font-medium hover:bg-red-50 hover:border-red-200 hover:text-red-700 transition-colors shadow-sm"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            PDF
                        </a>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-biru-primary text-white text-sm font-medium hover:bg-biru-dark transition-colors shadow-sm"
                            @click="printPage"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            Cetak
                        </button>
                    </div>
                </div>

                <!-- Per-hari groups -->
                <div class="space-y-5">
                    <div
                        v-for="group in jadwalByHari"
                        :key="group.hari"
                        class="bg-white rounded-2xl shadow-sm border border-garis/60 overflow-hidden"
                    >
                        <!-- Hari header -->
                        <div class="flex items-center justify-between px-5 py-3 bg-gradient-to-r from-biru-primary to-biru-dark">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-white/20 flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <h3 class="text-white font-bold font-heading text-sm tracking-wide">{{ group.hari }}</h3>
                            </div>
                            <span class="bg-white/20 text-white text-xs font-semibold px-2.5 py-1 rounded-full">
                                {{ group.sesis.length }} sesi
                            </span>
                        </div>

                        <!-- Table -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-garis bg-biru-tint/40">
                                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-biru-primary uppercase tracking-wide w-32">Jam</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-biru-primary uppercase tracking-wide">Mata Kuliah</th>
                                        <th class="px-4 py-3 text-center text-[11px] font-semibold text-biru-primary uppercase tracking-wide w-12">SKS</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-biru-primary uppercase tracking-wide w-20">Kelas</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-biru-primary uppercase tracking-wide">Dosen</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-biru-primary uppercase tracking-wide w-28">Laboran</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-biru-primary uppercase tracking-wide w-24">Ruangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(sesi, idx) in group.sesis"
                                        :key="sesi.id"
                                        :class="[
                                            'border-b border-garis/50 transition-colors hover:bg-biru-tint/30',
                                            idx % 2 === 1 ? 'bg-slate-50/50' : 'bg-white',
                                        ]"
                                    >
                                        <!-- Jam -->
                                        <td class="px-5 py-3.5">
                                            <div class="font-mono text-xs font-semibold text-abu-teks">
                                                {{ formatJam(sesi.jam_mulai) }}
                                            </div>
                                            <div class="font-mono text-[10px] text-abu-sekunder">
                                                {{ formatJam(sesi.jam_selesai) }}
                                            </div>
                                        </td>

                                        <!-- Mata kuliah + komponen -->
                                        <td class="px-4 py-3.5">
                                            <div class="font-semibold text-abu-teks text-sm leading-snug">
                                                {{ sesi.mata_kuliah?.nama }}
                                            </div>
                                            <span
                                                :class="[
                                                    'inline-flex items-center mt-1 text-[10px] font-semibold px-2 py-0.5 rounded-full',
                                                    sesi.komponen === 'PRAKTIKUM'
                                                        ? 'bg-purple-100 text-purple-700'
                                                        : 'bg-biru-tint text-biru-primary',
                                                ]"
                                            >
                                                {{ sesi.komponen === 'PRAKTIKUM' ? '⚗ PRAKTIKUM' : '📖 TEORI' }}
                                            </span>
                                        </td>

                                        <!-- SKS -->
                                        <td class="px-4 py-3.5 text-center">
                                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-biru-tint text-biru-primary text-xs font-bold">
                                                {{ sesi.mata_kuliah?.sks }}
                                            </span>
                                        </td>

                                        <!-- Kelas -->
                                        <td class="px-4 py-3.5">
                                            <span class="font-bold text-abu-teks text-sm">{{ sesi.kelas?.kode }}</span>
                                        </td>

                                        <!-- Dosen -->
                                        <td class="px-4 py-3.5">
                                            <span v-if="sesi.dosen" class="text-abu-teks text-xs">
                                                {{ sesi.dosen.gelar ? sesi.dosen.gelar + ' ' : '' }}{{ sesi.dosen.nama }}
                                            </span>
                                            <span v-else class="text-abu-sekunder text-xs">—</span>
                                        </td>

                                        <!-- Laboran -->
                                        <td class="px-4 py-3.5">
                                            <span v-if="sesi.laboran" class="text-abu-teks text-xs">{{ sesi.laboran.nama }}</span>
                                            <span v-else class="text-abu-sekunder text-xs">—</span>
                                        </td>

                                        <!-- Ruangan -->
                                        <td class="px-4 py-3.5">
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-abu-teks bg-gray-100 px-2 py-0.5 rounded-lg">
                                                <svg class="w-3 h-3 text-abu-sekunder flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                                </svg>
                                                {{ sesi.ruangan?.kode ?? '—' }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </PublicLayout>
</template>

<style>
@media print {
    header, footer, .print\:hidden { display: none !important; }
    body { background: white !important; }
    .bg-gradient-to-br { background: #1e40af !important; -webkit-print-color-adjust: exact; }
}
</style>
