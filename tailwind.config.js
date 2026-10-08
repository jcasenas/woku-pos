import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                woku: {
                    black: '#111111',
                    ink:   '#1F1F1F',
                    red:   '#E1382D',
                    'red-dark': '#B32A21',
                    muted: '#6B7280',

                    // Light surfaces
                    bg:      '#F3F3F5',
                    surface: '#FAFAFB',
                    band:    '#E8E8EC',
                    border:  '#EAEAEC',

                    // Dark surfaces
                    'bg-dark':      '#111111',
                    'surface-dark': '#1A1A1A',
                    'band-dark':    '#1F1F1F',
                    'border-dark':  '#2A2A2A',

                    // -------------------------------------------------
                    // Report header tier — medium dark grey.
                    // -------------------------------------------------
                    'header-band': '#E8E8EC',

                    // -------------------------------------------------
                    // Badge tokens — paired *_bg / *_fg values, each with
                    // a light and a dark version. Consumed by the
                    // woku-badge-* component classes in resources/css/app.css.
                    // -------------------------------------------------

                    // Danger — "Out of stock", "Expired"
                    'danger-bg':      '#FEE2E2',
                    'danger-fg':      '#B32A21',
                    'danger-bg-dark': 'rgba(225, 56, 45, 0.18)',
                    'danger-fg-dark': '#FF7A70',

                    // Warn — "Low", "N days to expiry", "Expires today"
                    'warn-bg':      '#FEF3C7',
                    'warn-fg':      '#92400E',
                    'warn-bg-dark': 'rgba(245, 158, 11, 0.18)',
                    'warn-fg-dark': '#FBBF24',

                    // OK — "Enabled"
                    'ok-bg':      '#D1FAE5',
                    'ok-fg':      '#047857',
                    'ok-bg-dark': 'rgba(16, 185, 129, 0.18)',
                    'ok-fg-dark': '#6EE7B7',

                    // Neutral — "Disabled"
                    'neutral-bg':      '#E8E8EC',
                    'neutral-fg':      '#6B7280',
                    'neutral-bg-dark': 'rgba(255, 255, 255, 0.10)',
                    'neutral-fg-dark': '#9CA3AF',
                },
            },
        },
    },

    plugins: [forms],
};