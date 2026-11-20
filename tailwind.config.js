import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: ['selector', ':root:not(.cbm-light)'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/livewire/livewire/src/Features/SupportPagination/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Helvetica Neue"', 'Helvetica', 'Arial', ...defaultTheme.fontFamily.sans],
                heading: ['Montserrat', '"Helvetica Neue"', 'Helvetica', 'Arial', 'sans-serif'],
            },
            colors: {
                cbm: {
                    bg: '#17161B',
                    card: '#222127',
                    surface: '#222127',
                    'surface-high': '#2C2B33',
                    border: '#34333C',
                    lime: '#D2FC59',
                    blue: '#5B7FFF',
                    'blue-card': '#3F5FE0',
                    lavender: '#DAD9FB',
                    'lavender-dark': '#38366B',
                    'lavender-surface': '#2E2D4D',
                    text: '#F5F5F7',
                    'text-secondary': '#A09FAB',
                    'text-disabled': '#6B6A75',
                    success: '#3DDC97',
                    'success-bg': '#123326',
                    'success-text': '#7BEBB8',
                    warning: '#FFB84D',
                    'warning-bg': '#3A2A0E',
                    'warning-text': '#FFD08A',
                    danger: '#FF6B6B',
                    'danger-bg': '#3A1A1C',
                    'danger-text': '#FF9E9E',
                    info: '#5B7FFF',
                    'info-bg': '#1E2447',
                    'info-text': '#9DB2FF',
                    neutral: '#6B6A75',
                    'neutral-bg': '#2C2B33',
                    'neutral-text': '#A09FAB',
                },
            },
        },
    },

    plugins: [forms],
};
