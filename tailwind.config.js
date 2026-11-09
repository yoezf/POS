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
                // Warm maroon: the one accent colour of the app.
                brand: {
                    50: '#fbf4f5', 100: '#f6e4e7', 200: '#ecc6cc', 300: '#dc9aa4', 400: '#c66575',
                    500: '#ab3f52', 600: '#8f2c3f', 700: '#762233', 800: '#5f1c2a', 900: '#4a1622',
                },
            },
        },
    },

    plugins: [forms],
};
