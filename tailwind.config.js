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
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },

            colors: {
                // Violet de marque : boutons principaux, liens, états actifs.
                brand: {
                    50: '#F6F2FF',
                    100: '#EDE6FE',
                    200: '#DCCCFD',
                    300: '#C4A7FB',
                    400: '#A97BF7',
                    500: '#8B4FF0',
                    600: '#7C3AED',
                    700: '#6926CE',
                    800: '#5720A8',
                    900: '#471C87',
                },
                // Lavande très clair : fonds de page et de sections.
                lilac: {
                    50: '#FBFAFF',
                    100: '#F4F1FB',
                    200: '#EAE4F7',
                },
            },

            borderRadius: {
                card: '1.25rem',
            },

            boxShadow: {
                // Ombres douces et diffuses, jamais dures.
                soft: '0 2px 12px -2px rgb(76 29 149 / 0.07), 0 1px 3px -1px rgb(76 29 149 / 0.05)',
                lift: '0 12px 32px -8px rgb(76 29 149 / 0.16)',
            },
        },
    },

    plugins: [forms],
};
