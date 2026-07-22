<script setup>
import { ref, computed, watch } from 'vue'
import { useForm, Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import Badge        from '@/Components/Sipenjad/Badge.vue'
import SelectInput  from '@/Components/Sipenjad/SelectInput.vue'

const page      = usePage()
const userRole  = computed(() => page.props.auth?.user?.role)
const isKaprodi = computed(() => userRole.value === 'kaprodi')

const props = defineProps({
    bloks:         { type: Array,  default: () => [] },
    programStudis: { type: Array,  default: () => [] },
    blokAktif:     { type: Object, default: null },
    selectedBlok:  { type: Object, default: null },
    prereqs:       { type: Object, default: () => ({}) },
    riwayat:       { type: Array,  default: () => [] },
})

// ── Form ──────────────────────────────────────────────────────────────
const form = useForm({
    blok_id:          props.selectedBlok?.id ?? props.blokAktif?.id ?? '',
    program_studi_id: '',
    nama:             '',
    mode:             'global',
})

const jobStatus  = ref(null)  // null | 'queued' | 'running' | 'done' | 'failed'
const jobMessage = ref('')

// Reload prereqs + riwayat when blok selection changes
watch(() => form.blok_id, (newId) => {
    if (!newId) return
    router.get(route('jadwal.generate'), { blok_id: newId }, {
        preserveState:  true,
        preserveScroll: true,
        only: ['prereqs', 'riwayat', 'selectedBlok'],
    })
})

const generate = () => {
    form.post(route('jadwal.store'), {
        onStart:   () => { jobStatus.value = 'queued';  jobMessage.value = 'Permintaan dikirim ke queue…' },
        onSuccess: () => { jobStatus.value = 'running'; jobMessage.value = 'Engine penjadwalan berjalan di background. Halaman akan otomatis diperbarui saat selesai.' },
        onError:   () => { jobStatus.value = 'failed';  jobMessage.value = 'Generate gagal. Periksa validasi di atas.' },
    })
}

// ── Derived ───────────────────────────────────────────────────────────
const selectedBlokData = computed(() => props.selectedBlok ?? props.bloks.find(b => b.id == form.blok_id))

const blokLabel = computed(() => {
    const b = selectedBlokData.value
    if (!b) return null
    return `Blok ${b.nomor} — ${b.semester?.jenis} ${b.semester?.tahun_akademik?.tahun}`
})

const namePlaceholder = computed(() =>
    blokLabel.value ? `Generate otomatis — ${blokLabel.value}` : 'Generate otomatis'
)

// ── Prereq checks ─────────────────────────────────────────────────────
const checks = computed(() => {
    const p = props.prereqs
    return [
        {
            label: 'Program Studi',
            sub:   `${p.jumlah_prodi ?? 0} prodi terdaftar`,
            ok:    (p.jumlah_prodi ?? 0) > 0,
            critical: true,
        },
        {
            label: 'Dosen Aktif',
            sub:   `${p.jumlah_dosen ?? 0} dosen tersedia`,
            ok:    (p.jumlah_dosen ?? 0) > 0,
            critical: true,
        },
        {
            label: 'Ruangan Aktif',
            sub:   `${p.jumlah_ruangan ?? 0} ruangan tersedia`,
            ok:    (p.jumlah_ruangan ?? 0) > 0,
            critical: true,
        },
        {
            label: form.blok_id ? 'Mata Kuliah (blok dipilih)' : 'Mata Kuliah (blok aktif)',
            sub:   `${p.jumlah_matkul ?? 0} matkul di blok ini`,
            ok:    (p.jumlah_matkul ?? 0) > 0,
            critical: true,
        },
        {
            label: form.blok_id ? 'Kelas / Rombel (blok dipilih)' : 'Kelas / Rombel (blok aktif)',
            sub:   `${p.jumlah_kelas ?? 0} kelas di blok ini`,
            ok:    (p.jumlah_kelas ?? 0) > 0,
            critical: true,
        },
        {
            label: 'Matriks Kompetensi',
            sub:   `${p.jumlah_kompetensi ?? 0} pasangan dosen–matkul`,
            ok:    (p.jumlah_kompetensi ?? 0) > 0,
            critical: true,
        },
        {
            label: 'Aturan Waktu',
            sub:   p.aturan_waktu_ok ? 'Jam operasional terkonfigurasi' : 'Belum dikonfigurasi',
            ok:    !!p.aturan_waktu_ok,
            critical: true,
        },
        {
            label: 'Aturan Durasi',
            sub:   p.aturan_durasi_ok ? 'TEORI & PRAKTIKUM terkonfigurasi' : 'Belum dikonfigurasi',
            ok:    !!p.aturan_durasi_ok,
            critical: false,
        },
    ]
})

const allCriticalOk = computed(() => checks.value.filter(c => c.critical).every(c => c.ok))
const failedCount   = computed(() => checks.value.filter(c => !c.ok).length)

const statusVariant = (status) => ({
    DRAFT: 'draft', TERVALIDASI: 'tervalidasi', TERBIT: 'terbit',
}[status] ?? 'default')

// ── Hard Constraints — semua 16 ───────────────────────────────────────
const hardConstraints = [
    { id: 'HC-1',  label: 'Tidak ada bentrok dosen' },
    { id: 'HC-2',  label: 'Tidak ada bentrok ruangan' },
    { id: 'HC-3',  label: 'Tidak ada bentrok kelas / rombel' },
    { id: 'HC-4',  label: 'Tidak ada bentrok laboran' },
    { id: 'HC-5',  label: 'Tipe ruang cocok (kelas/lab & spesialisasi)' },
    { id: 'HC-6',  label: 'Kapasitas ruang ≥ jumlah mahasiswa kelas' },
    { id: 'HC-7',  label: 'Sesi dalam jam operasional global' },
    { id: 'HC-8',  label: 'Tidak menabrak blokir waktu (istirahat, Jumat)' },
    { id: 'HC-9',  label: 'Durasi sesi = aturan SKS × tipe (teori/praktikum)' },
    { id: 'HC-10', label: 'Hanya dosen berkompetensi; beban ≤ beban_maks' },
    { id: 'HC-11', label: 'Semua matkul wajib blok terjadwal' },
    { id: 'HC-12', label: 'Matkul (Nx Pertemuan) → N sesi di hari berbeda' },
    { id: 'HC-13', label: 'Sesi terkunci tidak dipindah saat regenerasi' },
    { id: 'HC-14', label: 'Hormati ketidaktersediaan dosen & laboran' },
    { id: 'HC-15', label: 'Gedung/ruang eksklusif hanya untuk prodi pemiliknya' },
    { id: 'HC-16', label: 'Matkul berkomponen ganda → sesi teori & praktikum terpisah' },
]
</script>

<template>
    <Head title="Generate Jadwal" />
    <AppLayout>
        <template #header>
            <div class="flex items-center gap-2 text-sm">
                <Link :href="route('jadwal.index')" class="text-abu-sekunder hover:text-biru-primary">Jadwal Kuliah</Link>
                <span class="text-abu-sekunder">/</span>
                <span class="text-abu-teks font-semibold">Generate</span>
            </div>
        </template>

        <!-- ── Page title ── -->
        <div class="mb-4">
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div>
                    <h1 class="text-h2 font-heading text-abu-teks">Generate Jadwal Otomatis</h1>
                    <p class="text-abu-sekunder text-sm mt-1">
                        Jalankan mesin penjadwalan berbasis <em>constraint</em> (greedy backtracking + local search).
                        Proses berjalan di background via Laravel Queue.
                    </p>
                </div>
                <!-- Role badge -->
                <div class="flex-shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-biru-tint border border-biru-300 text-biru-dark text-xs font-semibold">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    {{ isKaprodi ? 'Kaprodi' : 'Admin Sistem' }}
                </div>
            </div>
        </div>

        <!-- ── Status banner ── -->
        <Transition enter-active-class="transition-all duration-300" enter-from-class="opacity-0 -translate-y-2">
            <div v-if="jobStatus" class="mb-6 rounded-xl border p-4 flex items-start gap-3"
                :class="{
                    'border-biru-300 bg-biru-tint':     jobStatus === 'queued',
                    'border-biru-primary bg-biru-tint':  jobStatus === 'running',
                    'border-sukses bg-green-50':         jobStatus === 'done',
                    'border-bahaya bg-red-50':           jobStatus === 'failed',
                }"
            >
                <div v-if="jobStatus === 'running'" class="w-5 h-5 border-2 border-biru-primary border-t-transparent rounded-full animate-spin flex-shrink-0 mt-0.5" />
                <svg v-else-if="jobStatus === 'done'" class="w-5 h-5 text-sukses flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <svg v-else-if="jobStatus === 'failed'" class="w-5 h-5 text-bahaya flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <svg v-else class="w-5 h-5 text-biru-primary flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div>
                    <p class="text-sm font-medium text-abu-teks">{{ jobMessage }}</p>
                    <p v-if="jobStatus === 'running'" class="text-xs text-abu-sekunder mt-0.5">
                        Target selesai: &lt; 2 menit untuk 5 prodi. Lihat hasilnya di
                        <Link :href="route('jadwal.index')" class="text-biru-primary underline">halaman jadwal</Link>.
                    </p>
                </div>
            </div>
        </Transition>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- ════════════════════════════════════════════
                 KOLOM KIRI: Form generate
            ════════════════════════════════════════════ -->
            <div class="lg:col-span-2 space-y-5">

                <!-- Alert: data belum siap -->
                <div v-if="failedCount > 0 && !jobStatus" class="rounded-xl border border-peringatan bg-orange-50 p-4 flex items-start gap-3">
                    <svg class="w-5 h-5 text-peringatan flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-peringatan">{{ failedCount }} prasyarat belum terpenuhi</p>
                        <p class="text-xs text-orange-700 mt-0.5">Lihat daftar di sebelah kanan. Lengkapi data master terlebih dahulu agar generate dapat berjalan optimal.</p>
                    </div>
                </div>

                <!-- Form card -->
                <form @submit.prevent="generate" class="bg-white rounded-xl border border-garis p-6 space-y-5">

                    <!-- Blok -->
                    <div>
                        <label class="block text-xs font-semibold text-abu-sekunder mb-1.5 uppercase tracking-wide">
                            Blok yang Akan Dijadwalkan <span class="text-bahaya">*</span>
                        </label>
                        <SelectInput
                            v-model="form.blok_id"
                            :options="bloks"
                            value-key="id"
                            :label-fn="b => 'Blok ' + b.nomor + ' — ' + (b.semester?.jenis ?? '') + ' ' + (b.semester?.tahun_akademik?.tahun ?? '') + (b.is_aktif ? ' ★' : '')"
                            placeholder="— Pilih Blok —"
                            :error="!!form.errors.blok_id"
                        />
                        <p v-if="form.errors.blok_id" class="text-bahaya text-xs mt-1">{{ form.errors.blok_id }}</p>
                        <p v-if="blokLabel" class="text-biru-primary text-xs mt-1 font-medium">
                            Dipilih: {{ blokLabel }}
                        </p>
                    </div>

                    <!-- Nama versi -->
                    <div>
                        <label class="block text-xs font-semibold text-abu-sekunder mb-1.5 uppercase tracking-wide">
                            Nama Versi Jadwal
                        </label>
                        <input
                            v-model="form.nama"
                            type="text"
                            :placeholder="namePlaceholder"
                            class="w-full rounded-lg border-garis text-sm focus:border-biru-primary focus:ring-biru-primary"
                        />
                        <p class="text-[10px] text-abu-sekunder mt-1">Kosongkan untuk nama otomatis.</p>
                    </div>

                    <!-- Mode generate (hanya untuk Admin) -->
                    <div v-if="!isKaprodi">
                        <label class="block text-xs font-semibold text-abu-sekunder mb-2 uppercase tracking-wide">Mode Generate</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label :class="['flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition-all', form.mode === 'global' ? 'border-biru-primary bg-biru-tint shadow-sm' : 'border-garis hover:border-biru-300 hover:bg-biru-tint-2']">
                                <input v-model="form.mode" type="radio" value="global" class="mt-0.5 text-biru-primary focus:ring-biru-primary" />
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-sm text-abu-teks">Global</span>
                                        <span class="text-[10px] px-1.5 py-0.5 rounded-full bg-biru-primary text-white font-medium">Rekomendasi</span>
                                    </div>
                                    <p class="text-[11px] text-abu-sekunder mt-1 leading-relaxed">
                                        Semua 5 prodi dijadwalkan sekaligus dalam 1 kolam sumber daya.
                                        Hasil paling optimal, mencegah rebutan dosen &amp; ruangan antar prodi.
                                    </p>
                                </div>
                            </label>
                            <label :class="['flex items-start gap-3 p-4 rounded-xl border-2 cursor-pointer transition-all', form.mode === 'bertahap' ? 'border-biru-primary bg-biru-tint shadow-sm' : 'border-garis hover:border-biru-300 hover:bg-biru-tint-2']">
                                <input v-model="form.mode" type="radio" value="bertahap" class="mt-0.5 text-biru-primary focus:ring-biru-primary" />
                                <div>
                                    <span class="font-semibold text-sm text-abu-teks">Bertahap (Per Prodi)</span>
                                    <p class="text-[11px] text-abu-sekunder mt-1 leading-relaxed">
                                        Satu prodi dijadwalkan, sumber dayanya dikunci.
                                        Prodi berikutnya menjadwal di sisa yang tersedia.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Pilih prodi (Admin: jika mode bertahap | Kaprodi: selalu) -->
                    <div v-if="isKaprodi" class="rounded-lg border border-biru-300/40 bg-biru-tint p-4">
                        <p class="text-xs font-semibold text-biru-dark mb-1">Generate Per Prodi (Mode Kaprodi)</p>
                        <p class="text-[11px] text-biru-dark/80">
                            Jadwal akan digenerate khusus untuk prodi Anda. Sumber daya (dosen, ruangan) yang sudah dipakai prodi lain yang sudah TERBIT akan dihindari otomatis.
                        </p>
                    </div>
                    <div v-else-if="form.mode === 'bertahap'" class="rounded-lg border border-garis p-4 bg-biru-tint-2">
                        <label class="block text-xs font-semibold text-abu-sekunder mb-1.5 uppercase tracking-wide">
                            Program Studi <span class="text-bahaya">*</span>
                        </label>
                        <SelectInput
                            v-model="form.program_studi_id"
                            :options="programStudis"
                            value-key="id"
                            :label-fn="ps => ps.kode + ' — ' + ps.nama"
                            placeholder="— Pilih Prodi —"
                        />
                        <p class="text-[10px] text-abu-sekunder mt-1.5">
                            Prodi yang sudah TERBIT jadwalnya akan mengunci sumber dayanya secara otomatis.
                        </p>
                    </div>

                    <!-- Algoritma info -->
                    <div class="rounded-lg border border-biru-300/40 bg-biru-tint p-4">
                        <p class="text-xs font-semibold text-biru-dark mb-2 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            Cara Kerja Engine (Pure PHP)
                        </p>
                        <ol class="text-[11px] text-biru-dark space-y-0.5 list-decimal list-inside">
                            <li><strong>Penempatan:</strong> Greedy + backtracking — sesi diurutkan dari yang paling sulit (butuh lab khusus, dosen langka, banyak pertemuan).</li>
                            <li><strong>Optimasi:</strong> Local search — tukar/geser sesi untuk meminimalkan jam kosong (SC-1) dan meratakan beban (SC-2, SC-7) tanpa melanggar hard constraint.</li>
                        </ol>
                        <p class="text-[10px] text-biru-dark/70 mt-2">
                            Target: &lt; 2 menit · Semua 16 hard constraint (HC-1…HC-16) dijamin terpenuhi.
                        </p>
                    </div>

                    <!-- Tombol submit -->
                    <div class="flex items-center justify-between pt-1">
                        <p v-if="!allCriticalOk" class="text-xs text-peringatan font-medium">
                            Lengkapi prasyarat terlebih dahulu (lihat kanan)
                        </p>
                        <p v-else-if="!form.blok_id" class="text-xs text-abu-sekunder">
                            Pilih blok terlebih dahulu
                        </p>
                        <div v-else />

                        <button
                            type="submit"
                            :disabled="form.processing || !form.blok_id || jobStatus === 'running'"
                            :class="[
                                'inline-flex items-center gap-2 px-6 py-2.5 rounded-lg text-sm font-semibold transition-all',
                                allCriticalOk && form.blok_id
                                    ? 'bg-biru-primary text-white hover:bg-biru-dark disabled:opacity-60'
                                    : 'bg-gray-200 text-gray-400 cursor-not-allowed'
                            ]"
                        >
                            <div v-if="form.processing || jobStatus === 'running'" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin" />
                            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            {{ (form.processing || jobStatus === 'running') ? 'Memproses…' : 'Generate Jadwal' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- ════════════════════════════════════════════
                 KOLOM KANAN: Prereq + HC + Riwayat
            ════════════════════════════════════════════ -->
            <div class="space-y-5">

                <!-- Kesiapan data -->
                <div class="bg-white rounded-xl border border-garis overflow-hidden">
                    <div class="px-4 py-3 border-b border-garis bg-biru-tint-2">
                        <h2 class="font-semibold font-heading text-abu-teks text-sm">Kesiapan Data Master</h2>
                        <p class="text-abu-sekunder text-xs mt-0.5">
                            Semua item kritis (✗) harus terpenuhi sebelum generate.
                        </p>
                    </div>
                    <div class="divide-y divide-garis">
                        <div
                            v-for="c in checks"
                            :key="c.label"
                            class="flex items-start gap-3 px-4 py-2.5"
                        >
                            <div :class="['w-4 h-4 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5', c.ok ? 'bg-green-100' : 'bg-red-100']">
                                <svg v-if="c.ok" class="w-2.5 h-2.5 text-sukses" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <svg v-else class="w-2.5 h-2.5 text-bahaya" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p :class="['text-xs font-medium', c.ok ? 'text-abu-teks' : 'text-bahaya']">
                                    {{ c.label }}
                                    <span v-if="c.critical" class="text-[9px] font-normal text-abu-sekunder ml-1">(kritis)</span>
                                </p>
                                <p class="text-[10px] text-abu-sekunder">{{ c.sub }}</p>
                            </div>
                        </div>
                    </div>
                    <div :class="['px-4 py-3 border-t border-garis text-xs font-medium', allCriticalOk ? 'bg-green-50 text-sukses' : 'bg-orange-50 text-peringatan']">
                        <span v-if="allCriticalOk">✓ Data siap — generate dapat dijalankan</span>
                        <span v-else>✗ {{ failedCount }} item belum siap — lengkapi dulu</span>
                    </div>
                </div>

                <!-- Hard Constraints — semua 16 -->
                <div class="bg-white rounded-xl border border-garis overflow-hidden">
                    <div class="px-4 py-3 border-b border-garis bg-biru-tint-2">
                        <h2 class="font-semibold font-heading text-abu-teks text-sm">Hard Constraints (HC-1…HC-16)</h2>
                        <p class="text-abu-sekunder text-xs mt-0.5">Engine menjamin semua 16 constraint terpenuhi.</p>
                    </div>
                    <div class="px-4 py-3 grid grid-cols-1 gap-1.5">
                        <div v-for="hc in hardConstraints" :key="hc.id" class="flex items-start gap-2 text-xs">
                            <span class="text-biru-300 font-mono text-[10px] w-10 flex-shrink-0 pt-px">{{ hc.id }}</span>
                            <span class="text-abu-teks leading-snug">{{ hc.label }}</span>
                        </div>
                    </div>
                </div>

                <!-- Riwayat versi jadwal -->
                <div v-if="riwayat.length > 0" class="bg-white rounded-xl border border-garis overflow-hidden">
                    <div class="px-4 py-3 border-b border-garis bg-biru-tint-2 flex items-center justify-between">
                        <h2 class="font-semibold font-heading text-abu-teks text-sm">Riwayat Versi</h2>
                        <Link :href="route('jadwal.index')" class="text-biru-primary text-xs hover:underline">Lihat semua</Link>
                    </div>
                    <div class="divide-y divide-garis">
                        <div v-for="v in riwayat" :key="v.id" class="px-4 py-2.5 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-abu-teks text-xs font-medium truncate">{{ v.nama }}</p>
                                <p class="text-abu-sekunder text-[10px]">
                                    {{ v.blok?.semester?.tahun_akademik?.tahun }} · {{ v.program_studi?.kode ?? 'Global' }}
                                </p>
                            </div>
                            <Badge :variant="statusVariant(v.status)" size="sm">{{ v.status }}</Badge>
                        </div>
                    </div>
                </div>

                <!-- Empty riwayat -->
                <div v-else class="bg-white rounded-xl border border-garis px-4 py-6 text-center">
                    <p class="text-abu-sekunder text-xs">Belum ada riwayat generate untuk blok ini.</p>
                </div>

            </div>
        </div>
    </AppLayout>
</template>
