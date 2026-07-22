<script setup>
defineProps({
    columns: { type: Array, required: true },
    rows:    { type: Array, required: true },
    loading: { type: Boolean, default: false },
    emptyMessage: { type: String, default: 'Belum ada data.' },
})
</script>

<template>
    <div class="bg-white rounded-xl border border-garis overflow-hidden">
        <!-- Loading overlay -->
        <div v-if="loading" class="flex items-center justify-center py-16">
            <div class="w-6 h-6 border-2 border-biru-primary border-t-transparent rounded-full animate-spin" />
            <span class="ml-2 text-abu-sekunder text-sm">Memuat data…</span>
        </div>

        <template v-else>
            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-biru-primary">
                            <th
                                v-for="col in columns"
                                :key="col.key"
                                :class="[
                                    'px-4 py-3 text-left text-xs font-semibold text-white tracking-wide whitespace-nowrap',
                                    col.align === 'center' ? 'text-center' : '',
                                    col.align === 'right'  ? 'text-right'  : '',
                                ]"
                            >
                                {{ col.label }}
                            </th>
                            <th v-if="$slots.actions" class="px-4 py-3 text-right text-xs font-semibold text-white tracking-wide w-32">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Empty state -->
                        <tr v-if="rows.length === 0">
                            <td
                                :colspan="columns.length + ($slots.actions ? 1 : 0)"
                                class="py-12 text-center text-abu-sekunder text-sm"
                            >
                                {{ emptyMessage }}
                            </td>
                        </tr>

                        <!-- Data rows -->
                        <tr
                            v-for="(row, idx) in rows"
                            :key="idx"
                            :class="['border-t border-garis hover:bg-biru-tint-2 transition-colors', idx % 2 === 1 ? 'bg-biru-tint/30' : 'bg-white']"
                        >
                            <td
                                v-for="col in columns"
                                :key="col.key"
                                :class="[
                                    'px-4 py-3 text-abu-teks',
                                    col.align === 'center' ? 'text-center' : '',
                                    col.align === 'right'  ? 'text-right'  : '',
                                    col.mono ? 'font-mono text-xs' : '',
                                ]"
                            >
                                <slot :name="'cell-' + col.key" :row="row" :value="row[col.key]">
                                    {{ row[col.key] ?? '—' }}
                                </slot>
                            </td>
                            <td v-if="$slots.actions" class="px-4 py-3 text-right whitespace-nowrap">
                                <slot name="actions" :row="row" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination slot -->
            <div v-if="$slots.pagination" class="px-4 py-3 border-t border-garis">
                <slot name="pagination" />
            </div>
        </template>
    </div>
</template>
