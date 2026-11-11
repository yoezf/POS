import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Palette taken from the design references: a forest green app on soft sage-grey, with amber,
 * periwinkle and purple as the chart colours. Each colour has one job:
 *   brand (forest green)   sidebar, main buttons, links, the main chart colour
 *   kunyit (amber)         the target line, warnings, "ramai" highlights
 *   telang (periwinkle)    second chart colour, Laporan
 *   ungu (purple)          third chart colour
 *   pandan (mint green)    success
 *   cabai (chili red)      errors, negatives, late tickets: danger only
 *   kecap (dark green)     dark surfaces, tooltips
 *   canvas / mint          page background / the backdrop behind the floating app frame
 * Chart colours always sit beside a label or legend, never alone.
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
                    50: '#eef7f3', 100: '#d6ebe2', 200: '#aed7c5', 300: '#7fbca3', 400: '#4f9f81',
                    500: '#378a6c', 600: '#2d7a5e', 700: '#266550', 800: '#1f5242', 900: '#1a4337',
                },
                cabai: {
                    50: '#fdf3f3', 100: '#fbe4e5', 200: '#f6c9cc', 300: '#ee9fa5', 400: '#e2697a',
                    500: '#cf3f55', 600: '#b42639', 700: '#961d30', 800: '#7a1a2b', 900: '#631827',
                },
                telang: {
                    50: '#f3f3fc', 100: '#e5e5f8', 200: '#cdcdf1', 300: '#b0b0e8', 400: '#9696de',
                    500: '#7f7fd1', 600: '#6a69c2', 700: '#5655a6', 800: '#464585', 900: '#3a3a6b',
                },
                ungu: {
                    50: '#faf3fc', 100: '#f3e1f8', 200: '#e6c4f0', 300: '#d399e3', 400: '#bb66cf',
                    500: '#a143b8', 600: '#8a2fa0', 700: '#70268a', 800: '#5d2370', 900: '#4d205c',
                },
                pandan: {
                    50: '#ecf9f4', 100: '#d0f0e3', 200: '#a3e0c8', 300: '#6ccaa8', 400: '#35b088',
                    500: '#1a9970', 600: '#0f8660', 700: '#0c6c4e', 800: '#0c5640', 900: '#0b4735',
                },
                kunyit: {
                    50: '#fff8e8', 100: '#fdedc8', 200: '#fad88d', 300: '#f7c053', 400: '#f2a72c',
                    500: '#e0901a', 600: '#b86812', 700: '#924d13', 800: '#773e16', 900: '#633415',
                },
                kecap: {
                    200: '#cfdcd6', 300: '#a9bfb5', 400: '#7d988b', 600: '#3f5a4e', 700: '#2e4339',
                    800: '#23352d', 900: '#1a2822', 950: '#121c17',
                },
                canvas: '#eef1ee',
                mint: '#d3e8df',
            },
            boxShadow: {
                card: '0 1px 2px rgb(26 67 55 / 0.05), 0 4px 14px rgb(26 67 55 / 0.04)',
                frame: '0 24px 60px rgb(26 67 55 / 0.25)',
            },
        },
    },

    plugins: [forms],
};
