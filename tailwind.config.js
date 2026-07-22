import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                heading: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                'biru-primary': '#1565C0',
                'biru-dark':    '#0D47A1',
                'biru-600':     '#1976D2',
                'biru-300':     '#64B5F6',
                'biru-tint':    '#E8F1FB',
                'biru-tint-2':  '#F4F8FD',
                'abu-teks':     '#1F2A37',
                'abu-sekunder': '#5B6B7B',
                'garis':        '#D7E3F0',
                'sukses':       '#2E7D32',
                'peringatan':   '#ED6C02',
                'bahaya':       '#C62828',
            },
            fontSize: {
                'h1': ['28px', { lineHeight: '1.3', fontWeight: '700' }],
                'h2': ['22px', { lineHeight: '1.35', fontWeight: '600' }],
                'h3': ['18px', { lineHeight: '1.4', fontWeight: '600' }],
            },
        },
    },

    plugins: [forms],
};
