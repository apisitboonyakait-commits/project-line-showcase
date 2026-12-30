import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                // Warm Luxury Hospitality tokens (ดู .agents/design/design-system.md)
                cream: '#F5EDE2',
                ivory: '#FBF8F3',
                sand: '#EFE4D6',
                espresso: {
                    DEFAULT: '#241D18',
                    deep: '#17120F',
                    soft: '#2D241E',
                },
                bronze: {
                    DEFAULT: '#8E633A',
                    hover: '#734F2D',
                    light: '#C9A67E',
                },
                muted: '#6E6257',
                warm: '#E4D9CA',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', '"IBM Plex Sans Thai"', ...defaultTheme.fontFamily.sans],
                display: ['"Cormorant Garamond"', '"Noto Serif Thai"', 'Georgia', 'serif'],
                body: ['Lora', '"Noto Serif Thai"', 'Georgia', 'serif'],
            },
        },
    },

    plugins: [forms],
};
