<script setup>
defineProps({
    label:  { type: String, required: true },
    value:  { type: [String, Number], required: true },
    icon:   { type: String, default: 'default' },
    color:  { type: String, default: 'biru' },
    sub:    { type: String, default: '' },
})

const colorMap = {
    biru:     { bg: 'bg-biru-tint',        icon: 'bg-biru-primary text-white',   text: 'text-biru-primary' },
    sukses:   { bg: 'bg-green-50',          icon: 'bg-sukses text-white',          text: 'text-sukses' },
    peringatan:{ bg: 'bg-orange-50',        icon: 'bg-peringatan text-white',      text: 'text-peringatan' },
    abu:      { bg: 'bg-gray-50',           icon: 'bg-abu-sekunder text-white',    text: 'text-abu-teks' },
}

const iconPaths = {
    users:    'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
    academic: 'M12 14l9-5-9-5-9 5 9 5z M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
    building: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    calendar: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    check:    'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    default:  'M13 10V3L4 14h7v7l9-11h-7z',
}
</script>

<template>
    <div :class="['rounded-xl border border-garis p-5 flex items-start gap-4', colorMap[color]?.bg ?? 'bg-white']">
        <div :class="['w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0', colorMap[color]?.icon]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="iconPaths[icon] ?? iconPaths.default" />
            </svg>
        </div>
        <div class="min-w-0">
            <p class="text-abu-sekunder text-xs font-medium">{{ label }}</p>
            <p :class="['text-2xl font-bold font-heading mt-0.5', colorMap[color]?.text]">{{ value }}</p>
            <p v-if="sub" class="text-abu-sekunder text-xs mt-0.5">{{ sub }}</p>
        </div>
    </div>
</template>
