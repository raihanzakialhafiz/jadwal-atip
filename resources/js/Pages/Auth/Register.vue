<script setup>
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import GuestLayout from '@/Layouts/GuestLayout.vue'

const showPassword = ref(false)
const showConfirm  = ref(false)

const form = useForm({
    name: '', email: '', password: '', password_confirmation: '',
})

const submit = () => form.post(route('register'), {
    onFinish: () => form.reset('password', 'password_confirmation'),
})
</script>

<template>
    <GuestLayout>
        <Head title="Daftar — SIPENJAD" />

        <div class="bg-white border border-garis shadow-md overflow-hidden">

            <!-- Card header bar -->
            <div class="bg-biru-primary px-6 py-3.5 flex items-center gap-3">
                <div class="w-8 h-8 rounded bg-white/15 flex items-center justify-center flex-shrink-0">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-white font-bold text-sm tracking-[0.08em]">FORMULIR PENDAFTARAN AKUN</p>
                    <p class="text-white/60 text-[11px]">Isi data diri Anda untuk membuat akun</p>
                </div>
            </div>

            <!-- Form body -->
            <div class="px-7 py-7">
                <form @submit.prevent="submit" class="space-y-5">

                    <!-- Nama lengkap -->
                    <div>
                        <label for="name" class="block text-[11px] font-bold text-abu-sekunder uppercase tracking-[0.12em] mb-1.5">
                            Nama Lengkap <span class="text-bahaya">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <svg class="w-4 h-4 text-abu-sekunder/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                            </span>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                autocomplete="name"
                                autofocus
                                required
                                placeholder="Nama lengkap sesuai KTP"
                                :class="[
                                    'w-full pl-9 pr-4 py-2.5 border text-sm text-abu-teks placeholder-abu-sekunder/40 transition-colors focus:outline-none focus:ring-2 rounded-sm',
                                    form.errors.name
                                        ? 'border-bahaya bg-red-50 focus:border-bahaya focus:ring-bahaya/15'
                                        : 'border-garis bg-white focus:border-biru-primary focus:ring-biru-primary/15'
                                ]"
                            />
                        </div>
                        <p v-if="form.errors.name" class="mt-1.5 text-xs text-bahaya flex items-center gap-1">
                            <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-[11px] font-bold text-abu-sekunder uppercase tracking-[0.12em] mb-1.5">
                            Alamat Email <span class="text-bahaya">*</span>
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

                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-[11px] font-bold text-abu-sekunder uppercase tracking-[0.12em] mb-1.5">
                            Kata Sandi <span class="text-bahaya">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <svg class="w-4 h-4 text-abu-sekunder/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                            </span>
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="new-password"
                                required
                                placeholder="Min. 8 karakter"
                                :class="[
                                    'w-full pl-9 pr-10 py-2.5 border text-sm text-abu-teks placeholder-abu-sekunder/40 transition-colors focus:outline-none focus:ring-2 rounded-sm',
                                    form.errors.password
                                        ? 'border-bahaya bg-red-50 focus:border-bahaya focus:ring-bahaya/15'
                                        : 'border-garis bg-white focus:border-biru-primary focus:ring-biru-primary/15'
                                ]"
                            />
                            <button type="button" tabindex="-1"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-abu-sekunder/50 hover:text-abu-sekunder transition-colors"
                                @click="showPassword = !showPassword">
                                <svg v-if="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1.5 text-xs text-bahaya flex items-center gap-1">
                            <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Confirm password -->
                    <div>
                        <label for="password_confirmation" class="block text-[11px] font-bold text-abu-sekunder uppercase tracking-[0.12em] mb-1.5">
                            Konfirmasi Kata Sandi <span class="text-bahaya">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <svg class="w-4 h-4 text-abu-sekunder/50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </span>
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                :type="showConfirm ? 'text' : 'password'"
                                autocomplete="new-password"
                                required
                                placeholder="Ulangi kata sandi"
                                :class="[
                                    'w-full pl-9 pr-10 py-2.5 border text-sm text-abu-teks placeholder-abu-sekunder/40 transition-colors focus:outline-none focus:ring-2 rounded-sm',
                                    form.errors.password_confirmation
                                        ? 'border-bahaya bg-red-50 focus:border-bahaya focus:ring-bahaya/15'
                                        : 'border-garis bg-white focus:border-biru-primary focus:ring-biru-primary/15'
                                ]"
                            />
                            <button type="button" tabindex="-1"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-abu-sekunder/50 hover:text-abu-sekunder transition-colors"
                                @click="showConfirm = !showConfirm">
                                <svg v-if="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                            </button>
                        </div>
                        <p v-if="form.errors.password_confirmation" class="mt-1.5 text-xs text-bahaya flex items-center gap-1">
                            <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ form.errors.password_confirmation }}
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
                        {{ form.processing ? 'Mendaftar…' : 'BUAT AKUN SEKARANG' }}
                    </button>

                </form>
            </div>

            <!-- Card footer -->
            <div class="bg-biru-tint-2 border-t border-garis px-7 py-3 flex items-center justify-center gap-1.5">
                <span class="text-sm text-abu-sekunder">Sudah punya akun?</span>
                <Link :href="route('login')"
                    class="text-sm text-biru-primary font-bold hover:text-biru-dark transition-colors">
                    Masuk di Sini
                </Link>
            </div>
        </div>

    </GuestLayout>
</template>
