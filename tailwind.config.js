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
                    black: '#121211',
                    ink: '#201F1C',
                    red: '#E1382D',
                    'red-dark': '#B32A21',
                    cream: '#FAF9F6',
                    sand: '#F1F0EC',
                    'sand-dark': '#F1F0EC', 
                    muted: '#6B6963',
                },
            },
        },
    },

    plugins: [forms],
};