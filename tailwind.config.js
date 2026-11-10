import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Palette from an Indonesian kitchen. Each colour has one job:
 *   brand (cabai, chili red)   main actions, Penjualan, the sales chart
 *   telang (butterfly pea)     Laporan
 *   pandan (pandan leaf)       Produk & stok, good news
 *   kunyit (turmeric)          Pengaturan, warnings
 *   kecap (soy sauce)          the sidebar
 *   canvas                     page background, a faint pandan-tinted grey
 * Group colours sit beside a label and an icon, never alone (checked with the dataviz validator).
 */
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#fdf3f3', 100: '#fbe4e5', 200: '#f6c9cc', 300: '#ee9fa5', 400: '#e2697a',
                    500: '#cf3f55', 600: '#b42639', 700: '#961d30', 800: '#7a1a2b', 900: '#631827',
                },
                telang: {
                    50: '#f1f4fd', 100: '#e2e8fa', 200: '#c9d4f6', 300: '#a3b6ef', 400: '#7790e5',
                    500: '#566cd9', 600: '#4352cc', 700: '#3a43b3', 800: '#333b91', 900: '#2e3673',
                },
                pandan: {
                    50: '#edf9f3', 100: '#d3f0e1', 200: '#a8e0c5', 300: '#72c9a3', 400: '#3dad80',
                    500: '#179366', 600: '#0b8457', 700: '#0a6a47', 800: '#0b553a', 900: '#0a4631',
                },
                kunyit: {
                    50: '#fef8ec', 100: '#fcedcc', 200: '#f8d894', 300: '#f3bd59', 400: '#eca431',
                    500: '#d9871a', 600: '#b86812', 700: '#924d13', 800: '#773e16', 900: '#633415',
                },
                kecap: {
                    200: '#dccfca', 300: '#b9a7a1', 400: '#93807a', 600: '#5a423b', 700: '#44302b',
                    800: '#2f201c', 900: '#241815', 950: '#1b1210',
                },
                canvas: '#f3f5f2',
            },
        },
    },

    plugins: [forms],
};
