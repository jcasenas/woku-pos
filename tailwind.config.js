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
                },
            },
        },
    },

    plugins: [forms],
};