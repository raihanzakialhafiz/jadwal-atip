<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import GuestLayout from '@/Layouts/GuestLayout.vue'

defineProps({ status: { type: String } })

const form = useForm({ email: '' })
const submit = () => form.post(route('password.email'))
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi — SIPENJAD" />

        <div class="bg-white border border-garis shadow-md overflow-hidden">

            <!-- Card header bar -->
            <div class="bg-biru-primary px-6 py-3.5 flex items-center gap-3">
                <div class="w-8 h-8 rounded bg-white/15 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-white font-bold text-sm tracking-[0.08em]">PERMOHONAN RESET KATA SANDI</p>
                    <p class="text-white/60 text-[11px]">Tautan reset akan dikirim ke email Anda</p>
                </div>
            </div>

            <!-- Form body -->
            <div class="px-7 py-7">

                <!-- Info notice -->
                <div class="mb-5 flex items-start gap-3 bg-biru-tint border border-biru-300/40 px-4 py-3">
                    <svg class="w-4 h-4 text-biru-primary flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                    <p class="text-biru-primary text-xs leading-relaxed">
                        Masukkan alamat email terdaftar. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.
                    </p>
                </div>

                <!-- Success status -->
                <div v-if="status" class="mb-5 flex items-start gap-2.5 border border-sukses/30 bg-sukses/5 px-4 py-3">
                    <svg class="w-4 h-4 text-sukses flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <p class="text-sukses text-sm">{{ status }}</p>
                </div>

                <form @submit.prevent="submit" class="space-y-5">

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-[11px] font-bold text-abu-sekunder uppercase tracking-[0.12em] mb-1.5">
                            Alamat Email Terdaftar <span class="text-bahaya">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <svg class="w-4 h-4 text-abu-sekunder/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                autocomplete="username"
                                autofocus
                                required
                                placeholder="nama@poltek-atipadang.ac.id"
                                :class="[
                                    'w-full pl-9 pr-4 py-2.5 border text-sm text-abu-teks placeholder-abu-sekunder/40 transition-colors focus:outline-none focus:ring-2 rounded-sm',
                                    form.errors.email
                                        ? 'border-bahaya bg-red-50 focus:border-bahaya focus:ring-bahaya/15'
                                        : 'border-garis bg-white focus:border-biru-primary focus:ring-biru-primary/15'
                                ]"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1.5 text-xs text-bahaya flex items-center gap-1">
                            <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div class="border-t border-garis"></div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-biru-primary text-white text-sm font-bold tracking-[0.06em] hover:bg-biru-dark active:scale-[0.99] transition-all disabled:opacity-60 disabled:cursor-not-allowed rounded-sm"
                    >
                        <svg v-if="form.processing" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        {{ form.processing ? 'Mengirim…' : 'KIRIM TAUTAN RESET' }}
                    </button>

                </form>
            </div>

            <!-- Card footer -->
            <div class="bg-biru-tint-2 border-t border-garis px-7 py-3 flex items-center justify-center gap-1.5">
                <Link :href="route('login')"
                    class="inline-flex items-center gap-1.5 text-sm text-biru-primary font-bold hover:text-biru-dark transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    Kembali ke Halaman Masuk
                </Link>
            </div>
        </div>

    </GuestLayout>
</template>
