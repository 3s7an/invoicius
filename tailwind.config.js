import forms from '@tailwindcss/forms';

// Values live in resources/css/base/_theme.css. The mix keeps opacity modifiers such as bg-primary/20 working.
const color = (name) => `color-mix(in srgb, var(--color-${name}) calc(<alpha-value> * 100%), transparent)`;
const radius = (name) => `var(--radius-${name})`;

const grays = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,ts}',
    ],

    theme: {
        extend: {
            colors: {
                primary: {
                    DEFAULT: color('primary'),
                    hover: color('primary-hover'),
                    active: color('primary-active'),
                    soft: color('primary-soft'),
                    tint: color('primary-tint'),
                },
                accent: {
                    DEFAULT: color('accent'),
                    hover: color('accent-hover'),
                    contrast: color('accent-contrast'),
                },
                sidebar: {
                    DEFAULT: color('sidebar'),
                    active: color('sidebar-active'),
                    text: color('sidebar-text'),
                },
                danger: {
                    DEFAULT: color('danger'),
                    hover: color('danger-hover'),
                    soft: color('danger-soft'),
                },
                success: color('success'),
                page: color('page'),
                line: color('line'),
                gray: Object.fromEntries(grays.map((shade) => [shade, color(`gray-${shade}`)])),
            },
            borderRadius: {
                check: radius('check'),
                small: radius('small'),
                field: radius('field'),
                card: radius('card'),
                block: radius('block'),
                btn: radius('btn'),
            },
            fontFamily: {
                sans: 'var(--font-sans)',
            },
        },
    },

    plugins: [forms],
};
