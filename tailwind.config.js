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
                sans: ['"Be Vietnam Pro"', ...defaultTheme.fontFamily.sans],
                mono: ['"IBM Plex Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                canvas: 'var(--bg-canvas)',
                sidebar: 'var(--bg-sidebar)',
                surface: 'var(--bg-surface)',
                raised: 'var(--bg-raised)',
                hover: 'var(--bg-hover)',
                hairline: 'var(--border-hairline)',
                'line-strong': 'var(--border-strong)',
                ink: {
                    DEFAULT: 'var(--text-primary)',
                    secondary: 'var(--text-secondary)',
                    muted: 'var(--text-muted)',
                },
                brand: {
                    slate: 'var(--brand-slate)',
                    deep: 'var(--brand-slate-deep)',
                },
                accent: {
                    DEFAULT: 'var(--accent)',
                    hover: 'var(--accent-hover)',
                    fg: 'var(--accent-fg)',
                    soft: 'var(--accent-soft)',
                    text: 'var(--accent-text)',
                    border: 'var(--accent-border)',
                },
                info: {
                    DEFAULT: 'var(--semantic-info)',
                    soft: 'var(--semantic-info-soft)',
                },
                positive: {
                    DEFAULT: 'var(--semantic-positive)',
                    soft: 'var(--semantic-positive-soft)',
                },
                warning: {
                    DEFAULT: 'var(--semantic-warning)',
                    soft: 'var(--semantic-warning-soft)',
                },
                danger: {
                    DEFAULT: 'var(--semantic-danger)',
                    soft: 'var(--semantic-danger-soft)',
                },
            },
            boxShadow: {
                card: 'var(--shadow-card)',
                float: 'var(--shadow-float)',
            },
            transitionTimingFunction: {
                archival: 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
        },
    },

    plugins: [forms],
};
