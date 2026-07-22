<script setup>
import { Link } from '@inertiajs/vue3'
const year = new Date().getFullYear()
</script>

<template>
    <div class="min-h-screen flex flex-col" style="background-color:#EEF3FA;">

        <!-- ── Flag strip ── -->
        <div class="flex h-2 flex-shrink-0">
            <div class="flex-1 bg-red-700"></div>
            <div class="flex-1 bg-white"></div>
        </div>

        <!-- ── Official header ── -->
        <header class="bg-white border-b-[3px] border-biru-primary flex-shrink-0 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <!-- Emblem -->
                    <div class="w-12 h-12 sm:w-14 sm:h-14 flex-shrink-0">
                        <svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full drop-shadow-sm">
                            <circle cx="40" cy="40" r="39" fill="#0D47A1"/>
                            <circle cx="40" cy="40" r="36.5" fill="white"/>
                            <circle cx="40" cy="40" r="34" fill="#1565C0"/>
                            <circle cx="40" cy="36" r="12.5" fill="white"/>
                            <circle cx="40" cy="36" r="5.5"  fill="#1565C0"/>
                            <rect x="37" y="20" width="6" height="9" rx="2.5" fill="white"/>
                            <rect x="37" y="43" width="6" height="9" rx="2.5" fill="white"/>
                            <rect x="24" y="33" width="9" height="6" rx="2.5" fill="white"/>
                            <rect x="47" y="33" width="9" height="6" rx="2.5" fill="white"/>
                            <rect x="37" y="20" width="6" height="9" rx="2.5" fill="white" transform="rotate(45 40 36)"/>
                            <rect x="37" y="20" width="6" height="9" rx="2.5" fill="white" transform="rotate(135 40 36)"/>
                            <rect x="37" y="20" width="6" height="9" rx="2.5" fill="white" transform="rotate(225 40 36)"/>
                            <rect x="37" y="20" width="6" height="9" rx="2.5" fill="white" transform="rotate(315 40 36)"/>
                            <path d="M23 57 L40 53.5 L57 57 L57 63 Q40 60 23 63 Z" fill="white"/>
                            <line x1="40" y1="53.5" x2="40" y2="63" stroke="#1565C0" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[9px] sm:text-[10px] font-semibold text-abu-sekunder tracking-[0.15em] uppercase leading-tight">
                            Kementerian Perindustrian Republik Indonesia
                        </p>
                        <h1 class="text-biru-dark font-bold text-base sm:text-[1.15rem] leading-tight font-heading mt-0.5">
                            Politeknik ATI Padang
                        </h1>
                        <p class="text-abu-sekunder text-[10px] mt-0.5">
                            Jl. Bungo Pasang, Tabing, Kota Padang, Sumatera Barat 25171
                        </p>
                    </div>
                </div>

                <!-- Login button -->
                <Link
                    :href="route('login')"
                    class="flex-shrink-0 inline-flex items-center gap-1.5 px-4 py-2 bg-biru-primary text-white text-xs font-bold hover:bg-biru-dark transition-colors rounded-sm tracking-wide"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    MASUK SISTEM
                </Link>
            </div>
        </header>

        <!-- ── Application title bar ── -->
        <div class="bg-biru-dark flex-shrink-0">
            <div class="max-w-7xl mx-auto px-4 sm:px-8 py-2 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <svg class="w-3.5 h-3.5 text-white/70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span class="text-white text-xs font-bold tracking-[0.12em]">SIPENJAD</span>
                    <span class="text-white/40 text-xs hidden sm:inline">&#9135;</span>
                    <span class="text-white/65 text-xs hidden sm:inline">Jadwal Kuliah Mahasiswa — Akses Publik</span>
                </div>
                <span class="text-white/40 text-[10px] font-mono">v2.0</span>
            </div>
        </div>

        <!-- ── Main content ── -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- ── Footer ── -->
        <footer class="bg-white border-t border-garis flex-shrink-0">
            <div class="max-w-7xl mx-auto px-4 sm:px-8 py-3 flex flex-col sm:flex-row items-center justify-between gap-2">
                <p class="text-[11px] text-abu-sekunder text-center sm:text-left">
                    &copy; {{ year }} Politeknik ATI Padang &mdash; Kementerian Perindustrian RI
                </p>
                <p class="text-[11px] text-abu-sekunder">
                    SIPENJAD v2.0 &bull; Pusat Teknologi Informasi &amp; Pangkalan Data Akademik
                </p>
            </div>
        </footer>
    </div>
</template>
