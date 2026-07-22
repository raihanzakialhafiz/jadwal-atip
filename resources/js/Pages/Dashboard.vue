<script setup>
import { computed } from 'vue'
import { usePage, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import StatCard from '@/Components/Sipenjad/StatCard.vue'
import Badge from '@/Components/Sipenjad/Badge.vue'
import { Head } from '@inertiajs/vue3'

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    recentJadwal: { type: Array, default: () => [] },
    blokAktif: { type: Object, default: null },
})

const page = usePage()
const user = computed(() => page.props.auth?.user)
const role = computed(() => user.value?.role)

const greeting = computed(() => {
    const hour = new Date().getHours()
    if (hour < 11) return 'Selamat Pagi'
    if (hour < 15) return 'Selamat Siang'
    if (hour < 18) return 'Selamat Sore'
    return 'Selamat Malam'
})

const roleLabel = computed(() => ({
    admin: 'Administrator Sistem', kaprodi: 'Ketua Program Studi', validator: 'Validator Jadwal',
}[role.value] ?? role.value))

const tanggalHariIni = computed(() => {
    return new Date().toLocaleDateString('id-ID', {
        weekday: 'long', year: 'numeric', month: 'long', day: 'numeric',
    })
})

const adminStats = computed(() => [
    { label: 'Program Studi',  value: props.stats.jumlah_prodi  ?? 0, icon: 'academic',  color: 'biru' },
    { label: 'Dosen Aktif',    value: props.stats.jumlah_dosen  ?? 0, icon: 'users',     color: 'biru' },
    { label: 'Ruangan Aktif',  value: props.stats.jumlah_ruangan?? 0, icon: 'building',  color: 'abu' },
    { label: 'Kelas / Rombel', value: props.stats.jumlah_kelas  ?? 0, icon: 'users',     color: 'abu' },
])

const kaprodiStats = computed(() => [
    { label: 'Mata Kuliah Blok Ini', value: props.stats.jumlah_matkul ?? 0, icon: 'academic', color: 'biru' },
    { label: 'Kelas Aktif',          value: props.stats.jumlah_kelas  ?? 0, icon: 'users',    color: 'biru' },
    { label: 'Sesi Terjadwal',       value: props.stats.jumlah_sesi   ?? 0, icon: 'calendar', color: 'sukses' },
    { label: 'Konflik Terdeteksi',   value: props.stats.jumlah_konflik?? 0, icon: 'check',    color: props.stats.jumlah_konflik ? 'peringatan' : 'sukses' },
])

const validatorStats = computed(() => [
    { label: 'Jadwal Draft',       value: props.stats.draft       ?? 0, icon: 'calendar', color: 'abu' },
    { label: 'Menunggu Validasi',  value: props.stats.tervalidasi ?? 0, icon: 'check',    color: 'peringatan' },
    { label: 'Sudah Terbit',       value: props.stats.terbit      ?? 0, icon: 'check',    color: 'sukses' },
    { label: 'Total Jadwal',       value: props.stats.total       ?? 0, icon: 'calendar', color: 'biru' },
])

const currentStats = computed(() => {
    if (role.value === 'admin') return adminStats.value
    if (role.value === 'kaprodi') return kaprodiStats.value
    return validatorStats.value
})

const statusVariant = (status) => {
    return { DRAFT: 'draft', TERVALIDASI: 'tervalidasi', TERBIT: 'terbit' }[status] ?? 'default'
}
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout>
        <template #header>
            <span class="text-abu-teks font-semibold text-sm">Dashboard</span>
        </template>

        <!-- Welcome banner (government style) -->
        <div class="mb-6 overflow-hidden shadow-sm">
            <!-- Top strip: institution bar -->
            <div class="bg-biru-dark px-5 py-2 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <div class="flex h-1.5 w-6 overflow-hidden rounded-sm flex-shrink-0">
                        <div class="flex-1 bg-red-600"></div>
                        <div class="flex-1 bg-white"></div>
                    </div>
                    <span class="text-white/70 text-[10px] font-medium tracking-[0.1em] uppercase hidden sm:inline">
                        Politeknik ATI Padang &bull; Kementerian Perindustrian RI
                    </span>
                    <span class="text-white/70 text-[10px] font-medium tracking-[0.1em] uppercase sm:hidden">
                        Politeknik ATI Padang
                    </span>
                </div>
                <span class="text-white/50 text-[10px] font-mono">{{ tanggalHariIni }}</span>
            </div>

            <!-- Main welcome area -->
            <div class="bg-biru-primary px-5 py-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <!-- User avatar -->
                    <div class="w-12 h-12 rounded bg-white/15 border border-white/20 flex items-center justify-center flex-shrink-0">
                        <span class="text-white font-bold text-lg font-heading">{{ user?.name?.charAt(0)?.toUpperCase() }}</span>
                    </div>
                    <div>
                        <p class="text-blue-200 text-xs tracking-wide">{{ greeting }}, {{ roleLabel }}</p>
                        <h1 class="text-white text-lg font-bold font-heading leading-tight">{{ user?.name }}</h1>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span v-if="blokAktif"
                                class="inline-flex items-center gap-1 text-[10px] bg-white/15 text-white px-2 py-0.5 rounded-sm font-medium">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                Blok {{ blokAktif.nomor }} &mdash; {{ blokAktif.semester?.jenis }} {{ blokAktif.semester?.tahun_akademik?.tahun }}
                            </span>
                            <span v-else class="text-[10px] text-blue-300/70 italic">Belum ada blok aktif</span>
                        </div>
                    </div>
                </div>

                <!-- Action buttons -->
                <div class="hidden sm:flex flex-col items-end gap-2">
                    <Link
                        v-if="role === 'kaprodi'"
                        :href="route('jadwal.generate')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-white text-biru-primary text-xs font-bold hover:bg-biru-tint transition-colors rounded-sm tracking-wide"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        GENERATE JADWAL
                    </Link>
                    <Link
                        :href="route('jadwal.publik')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-white/15 text-white text-xs font-medium hover:bg-white/25 transition-colors rounded-sm"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        Jadwal Publik
                    </Link>
                </div>
            </div>

            <!-- Bottom status bar -->
            <div class="bg-biru-dark/80 px-5 py-1.5 flex items-center gap-3">
                <span class="text-white/40 text-[10px] uppercase tracking-[0.1em]">Status sistem:</span>
                <span class="flex items-center gap-1.5 text-[10px] text-white/70">
                    <span class="w-1.5 h-1.5 rounded-full bg-sukses animate-pulse"></span>
                    Operasional Normal
                </span>
                <span class="text-white/20 text-[10px]">|</span>
                <span class="text-white/50 text-[10px]">SIPENJAD v2.0</span>
            </div>
        </div>

        <!-- Stats grid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <StatCard
                v-for="s in currentStats"
                :key="s.label"
                :label="s.label"
                :value="s.value"
                :icon="s.icon"
                :color="s.color"
            />
        </div>

        <!-- Bottom grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

            <!-- Recent jadwal -->
            <div class="lg:col-span-2 bg-white rounded-xl border border-garis overflow-hidden">
                <div class="px-5 py-4 border-b border-garis flex items-center justify-between">
                    <h2 class="font-semibold font-heading text-abu-teks text-sm">Versi Jadwal Terbaru</h2>
                    <Link :href="route('jadwal.index')" class="text-biru-primary text-xs hover:underline">Lihat semua</Link>
                </div>
                <div v-if="recentJadwal.length === 0" class="py-10 text-center text-abu-sekunder text-sm">
                    Belum ada versi jadwal.
                </div>
                <div v-else>
                    <div
                        v-for="j in recentJadwal"
                        :key="j.id"
                        class="flex items-center gap-3 px-5 py-3 border-b border-garis last:border-0 hover:bg-biru-tint-2 transition-colors"
                    >
                        <div class="flex-1 min-w-0">
                            <p class="text-abu-teks text-sm font-medium truncate">{{ j.nama }}</p>
                            <p class="text-abu-sekunder text-xs">{{ j.blok?.semester?.tahun_akademik?.tahun }}</p>
                        </div>
                        <Badge :variant="statusVariant(j.status)">{{ j.status }}</Badge>
                    </div>
                </div>
            </div>

            <!-- Quick actions -->
            <div class="bg-white rounded-xl border border-garis p-5">
                <h2 class="font-semibold font-heading text-abu-teks text-sm mb-4">Aksi Cepat</h2>
                <div class="space-y-2">
                    <template v-if="role === 'admin'">
                        <Link :href="route('program-studi.index')" class="quick-action-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Program Studi
                        </Link>
                        <Link :href="route('dosen.index')" class="quick-action-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Kelola Dosen
                        </Link>
                        <Link :href="route('ruangan.index')" class="quick-action-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Kelola Ruangan
                        </Link>
                        <Link :href="route('pengguna.index')" class="quick-action-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Kelola Pengguna
                        </Link>
                    </template>
                    <template v-else-if="role === 'kaprodi'">
                        <Link :href="route('jadwal.generate')" class="quick-action-btn text-biru-primary font-semibold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            Generate Jadwal
                        </Link>
                        <Link :href="route('jadwal.index')" class="quick-action-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            Lihat Jadwal
                        </Link>
                        <Link :href="route('mata-kuliah.index')" class="quick-action-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            Mata Kuliah Blok
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="route('jadwal.index')" class="quick-action-btn">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Validasi Jadwal
                        </Link>
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.quick-action-btn {
    @apply flex items-center gap-2 w-full px-3 py-2.5 rounded-lg text-sm text-abu-teks hover:bg-biru-tint-2 hover:text-biru-primary transition-colors;
}
</style>
