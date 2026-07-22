<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { usePage, Link, router } from '@inertiajs/vue3'

// ── Auth ─────────────────────────────────────────────────────────────
const page = usePage()
const user = computed(() => page.props.auth?.user)
const role = computed(() => user.value?.role)

const roleLabel = computed(() => ({
    admin: 'Admin Sistem', kaprodi: 'Kaprodi', validator: 'Validator'
}[role.value] ?? role.value))

const logout = () => router.post(route('logout'))

// ── Sidebar state ─────────────────────────────────────────────────────
const sidebarOpen = ref(false)

// Open every group by default; any group the user collapses stays collapsed
// until they navigate away. Derived from navItems so no manual key list is needed.
const openGroups = ref([
    'master-data', 'akademik', 'kurikulum', 'jadwal', 'validasi', 'pengaturan',
])

const toggleGroup = (key) => {
    const idx = openGroups.value.indexOf(key)
    idx >= 0 ? openGroups.value.splice(idx, 1) : openGroups.value.push(key)
}
const isOpen = (key) => openGroups.value.includes(key)

// ── Route helpers ─────────────────────────────────────────────────────
const canRoute = (name) => { try { route(name); return true } catch { return false } }
const isActive = (name) => { try { return route().current(name) } catch { return false } }
const isGroupActive = (group) =>
    group.children?.some(c => isActive(c.href)) ?? false

// ── Navigation per role ───────────────────────────────────────────────
const adminNav = [
    {
        key: 'master-data', label: 'Master Data', icon: 'database',
        children: [
            { label: 'Program Studi', href: 'program-studi.index' },
            { label: 'Dosen', href: 'dosen.index' },
            { label: 'Laboran', href: 'laboran.index' },
            { label: 'Gedung', href: 'gedung.index' },
            { label: 'Ruangan', href: 'ruangan.index' },
            { label: 'Mata Kuliah', href: 'mata-kuliah.index' },
            { label: 'Kelas ', href: 'kelas.index' },
        ],
    },
    {
        key: 'akademik', label: 'Akademik', icon: 'book',
        children: [
            { label: 'Tahun Akademik', href: 'tahun-akademik.index' },
            { label: 'Semester & Blok', href: 'blok.index' },
        ],
    },
    // ── Jadwal (Admin juga bisa generate per PRD dapat diakses Admin) ──
    {
        key: 'jadwal', label: 'Jadwal Kuliah', icon: 'calendar',
        children: [
            { label: 'Generate Jadwal', href: 'jadwal.generate' },
            { label: 'Lihat Semua Jadwal', href: 'jadwal.index' },
        ],
    },
    {
        key: 'pengaturan', label: 'Pengaturan', icon: 'settings',
        children: [
            { label: 'Aturan Waktu', href: 'aturan-waktu.index' },
            { label: 'Aturan Durasi', href: 'aturan-durasi.index' },
            { label: 'Pengaturan Dokumen', href: 'pengaturan-dokumen.index' },
            { label: 'Bobot Constraint', href: 'pengaturan-bobot.index' },
        ],
    },
    { key: 'pengguna', label: 'Pengguna', icon: 'users', href: 'pengguna.index' },
]

const kaprodiNav = [
    {
        key: 'master-data', label: 'Master Data', icon: 'database',
        children: [
            { label: 'Dosen', href: 'dosen.index' },
        ],
    },
    {
        key: 'kurikulum', label: 'Kurikulum', icon: 'book',
        children: [
            { label: 'Mata Kuliah Blok', href: 'mata-kuliah.index' },
            { label: 'Matriks Kompetensi', href: 'matriks-kompetensi.index' },
            { label: 'Kelas / Rombel', href: 'kelas.index' },
        ],
    },
    {
        key: 'jadwal', label: 'Jadwal Kuliah', icon: 'calendar',
        children: [
            { label: 'Generate Jadwal', href: 'jadwal.generate' },
            { label: 'Lihat Jadwal', href: 'jadwal.index' },
        ],
    },
]

const validatorNav = [
    {
        key: 'validasi', label: 'Validasi', icon: 'check-circle',
        children: [
            { label: 'Jadwal Menunggu', href: 'jadwal.index' },
        ],
    },
]

const navItems = computed(() => {
    if (role.value === 'admin') return adminNav
    if (role.value === 'kaprodi') return kaprodiNav
    return validatorNav
})

// ── Toast notifications ────────────────────────────────────────────────
const TOAST_DURATION = 4500

const toast = ref(null) // { type: 'success'|'error', message: string, id: number }
const toastProgress = ref(100)
let toastTimer  = null
let progressRaf = null
let progressStart = null

const clearToast = () => {
    clearTimeout(toastTimer)
    cancelAnimationFrame(progressRaf)
    toast.value = null
    toastProgress.value = 100
    progressStart = null
}

const animateProgress = (ts) => {
    if (!progressStart) progressStart = ts
    const elapsed = ts - progressStart
    toastProgress.value = Math.max(0, 100 - (elapsed / TOAST_DURATION) * 100)
    if (elapsed < TOAST_DURATION) progressRaf = requestAnimationFrame(animateProgress)
}

const showToast = (type, message) => {
    clearToast()
    toast.value = { type, message, id: Date.now() }
    toastProgress.value = 100
    progressStart = null
    progressRaf = requestAnimationFrame(animateProgress)
    toastTimer = setTimeout(clearToast, TOAST_DURATION)
}

const checkFlash = () => {
    const f = page.props.flash
    if (f?.success) showToast('success', f.success)
    else if (f?.error) showToast('error', f.error)
}

onMounted(checkFlash)
watch(() => page.props.flash, checkFlash, { deep: true })

// ── Icons ─────────────────────────────────────────────────────────────
const icons = {
    database: 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4',
    calendar: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    book: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
    settings: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
    users: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
    'check-circle': 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
}
</script>

<template>
    <div class="flex h-screen bg-biru-tint-2 overflow-hidden">

        <!-- Mobile overlay -->
        <div v-if="sidebarOpen" class="fixed inset-0 z-20 bg-black/40 lg:hidden" @click="sidebarOpen = false" />

        <!-- ═══ SIDEBAR ═══ -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-30 flex flex-col w-64 bg-biru-primary',
                'transition-transform duration-300 lg:translate-x-0 lg:static lg:inset-auto lg:z-auto',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full'
            ]"
        >
            <!-- Logo -->
            <div class="flex items-center gap-2.5 px-4 py-3.5 border-b border-white/15 flex-shrink-0">
                <!-- Institutional emblem (white outline version) -->
                <div class="w-10 h-10 flex-shrink-0">
                    <svg viewBox="0 0 80 80" fill="none" class="w-full h-full">
                        <circle cx="40" cy="40" r="38" stroke="rgba(255,255,255,0.8)" stroke-width="2.5"/>
                        <circle cx="40" cy="40" r="33" stroke="rgba(255,255,255,0.2)" stroke-width="0.5"/>
                        <circle cx="40" cy="36" r="12.5" fill="rgba(255,255,255,0.85)"/>
                        <circle cx="40" cy="36" r="5.5" fill="rgba(13,71,161,0.95)"/>
                        <rect x="37.5" y="21" width="5" height="8" rx="2" fill="rgba(255,255,255,0.85)"/>
                        <rect x="37.5" y="43" width="5" height="8" rx="2" fill="rgba(255,255,255,0.85)"/>
                        <rect x="25" y="33.5" width="8" height="5" rx="2" fill="rgba(255,255,255,0.85)"/>
                        <rect x="47" y="33.5" width="8" height="5" rx="2" fill="rgba(255,255,255,0.85)"/>
                        <rect x="37.5" y="21" width="5" height="8" rx="2" fill="rgba(255,255,255,0.85)" transform="rotate(45 40 36)"/>
                        <rect x="37.5" y="21" width="5" height="8" rx="2" fill="rgba(255,255,255,0.85)" transform="rotate(135 40 36)"/>
                        <rect x="37.5" y="21" width="5" height="8" rx="2" fill="rgba(255,255,255,0.85)" transform="rotate(225 40 36)"/>
                        <rect x="37.5" y="21" width="5" height="8" rx="2" fill="rgba(255,255,255,0.85)" transform="rotate(315 40 36)"/>
                        <path d="M24 57 L40 53.5 L56 57 L56 62 Q40 59 24 62 Z" fill="rgba(255,255,255,0.85)"/>
                        <line x1="40" y1="53.5" x2="40" y2="62" stroke="rgba(13,71,161,0.9)" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-white font-bold text-sm font-heading tracking-wide leading-tight">SIPENJAD</p>
                    <p class="text-blue-100/80 text-[9.5px] truncate leading-tight">Politeknik ATI Padang</p>
                    <p class="text-blue-300/50 text-[8.5px] truncate">Kemenperindustrian RI</p>
                </div>
            </div>

            <!-- Nav links -->
            <nav class="flex-1 overflow-y-auto sidebar-scroll py-3 px-2 space-y-0.5">

                <!-- Dashboard -->
                <Link
                    :href="route('dashboard')"
                    :class="[
                        'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors',
                        isActive('dashboard')
                            ? 'bg-white/20 text-white'
                            : 'text-blue-100 hover:bg-white/10 hover:text-white'
                    ]"
                >
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Dashboard
                </Link>

                <!-- Dynamic nav items -->
                <template v-for="item in navItems" :key="item.key">

                    <!-- Single link (no children) -->
                    <Link
                        v-if="!item.children"
                        :href="canRoute(item.href) ? route(item.href) : '#'"
                        :class="[
                            'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors',
                            isActive(item.href)
                                ? 'bg-white/20 text-white'
                                : 'text-blue-100 hover:bg-white/10 hover:text-white'
                        ]"
                    >
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="icons[item.icon]" />
                        </svg>
                        {{ item.label }}
                    </Link>

                    <!-- Group with children -->
                    <div v-else>
                        <button
                            type="button"
                            :class="[
                                'w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors',
                                isGroupActive(item)
                                    ? 'bg-white/15 text-white'
                                    : 'text-blue-100 hover:bg-white/10 hover:text-white'
                            ]"
                            @click="toggleGroup(item.key)"
                        >
                            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="icons[item.icon]" />
                            </svg>
                            <span class="flex-1 text-left">{{ item.label }}</span>
                            <svg
                                class="w-3.5 h-3.5 transition-transform duration-200"
                                :class="{ 'rotate-90': isOpen(item.key) }"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>

                        <Transition
                            enter-active-class="transition-all duration-200 ease-out overflow-hidden"
                            enter-from-class="max-h-0 opacity-0"
                            enter-to-class="max-h-96 opacity-100"
                            leave-active-class="transition-all duration-150 ease-in overflow-hidden"
                            leave-from-class="max-h-96 opacity-100"
                            leave-to-class="max-h-0 opacity-0"
                        >
                            <div v-show="isOpen(item.key)" class="mt-0.5 ml-3 pl-3 border-l border-white/20 space-y-0.5">
                                <Link
                                    v-for="child in item.children"
                                    :key="child.href"
                                    :href="canRoute(child.href) ? route(child.href) : '#'"
                                    :class="[
                                        'flex items-center px-2 py-1.5 rounded-md text-xs font-medium transition-colors',
                                        isActive(child.href)
                                            ? 'bg-white/20 text-white'
                                            : 'text-blue-200 hover:bg-white/10 hover:text-white'
                                    ]"
                                >
                                    {{ child.label }}
                                </Link>
                            </div>
                        </Transition>
                    </div>
                </template>
            </nav>

            <!-- User info / logout -->
            <div class="flex-shrink-0 border-t border-white/15 p-3">
                <div class="flex items-center gap-2.5 px-1">
                    <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center flex-shrink-0">
                        <span class="text-white text-xs font-semibold">{{ user?.name?.charAt(0)?.toUpperCase() }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-white text-xs font-medium truncate">{{ user?.name }}</p>
                        <p class="text-blue-300 text-[10px]">{{ roleLabel }}</p>
                    </div>
                    <button type="button" title="Keluar" class="text-blue-300 hover:text-white p-1 rounded transition-colors" @click="logout">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <!-- ═══ MAIN CONTENT ═══ -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

            <!-- Top header bar -->
            <header class="flex-shrink-0 h-14 bg-white border-b border-garis flex items-center gap-3 px-4 lg:px-6">
                <button type="button" class="lg:hidden text-abu-sekunder hover:text-abu-teks" @click="sidebarOpen = !sidebarOpen">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div class="flex-1 min-w-0">
                    <slot name="header" />
                </div>

                <div class="flex items-center gap-2">
                    <slot name="header-actions" />
                </div>
            </header>

            <!-- Page content -->
            <main class="flex-1 overflow-y-auto">
                <div class="p-4 lg:p-6">
                    <slot />
                </div>
            </main>
        </div>
    </div>

    <!-- Toast notifications -->
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-x-full opacity-0"
        enter-to-class="translate-x-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="translate-x-0 opacity-100"
        leave-to-class="translate-x-full opacity-0"
    >
        <div
            v-if="toast"
            :key="toast.id"
            class="fixed bottom-5 right-5 z-50 w-80 rounded-xl bg-white border shadow-xl overflow-hidden"
            :class="toast.type === 'success' ? 'border-sukses/20' : 'border-bahaya/20'"
        >
            <!-- Content -->
            <div class="flex items-start gap-3 px-4 pt-4 pb-3">
                <!-- Icon -->
                <div class="flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center"
                    :class="toast.type === 'success' ? 'bg-sukses/10' : 'bg-bahaya/10'">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"
                        :class="toast.type === 'success' ? 'text-sukses' : 'text-bahaya'">
                        <path v-if="toast.type === 'success'" fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"/>
                        <path v-else fill-rule="evenodd"
                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                            clip-rule="evenodd"/>
                    </svg>
                </div>

                <!-- Text -->
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold uppercase tracking-wide mb-0.5"
                        :class="toast.type === 'success' ? 'text-sukses' : 'text-bahaya'">
                        {{ toast.type === 'success' ? 'Berhasil' : 'Gagal' }}
                    </p>
                    <p class="text-sm text-abu-teks leading-snug">{{ toast.message }}</p>
                </div>

                <!-- Dismiss -->
                <button
                    type="button"
                    class="flex-shrink-0 text-abu-sekunder/50 hover:text-abu-sekunder transition-colors p-0.5 rounded"
                    @click="clearToast"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Progress bar -->
            <div class="h-0.5 transition-none"
                :class="toast.type === 'success' ? 'bg-sukses' : 'bg-bahaya'"
                :style="{ width: toastProgress + '%' }"
            />
        </div>
    </Transition>
</template>
