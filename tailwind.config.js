import defaultTheme from 'tailwindcss/defaultTheme';
import twColors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/*
 * Public community bundle. Every colour the templates use is a CSS custom property
 * set by the active theme (resources/themes/<id>/theme.json, see ThemeManager).
 *
 * - Semantic tokens (bg-canvas, text-ink, bg-accent, ...) are what new templates use.
 * - The legacy palette names (zinc, orange, white) are aliased to theme tokens so the
 *   existing templates follow the theme without per-file rewrites.
 * - Status colours keep Tailwind's values, but their light text shades can be darkened
 *   by a light theme (text-red-400 is unreadable on white).
 *
 * The Admin CP has its own config (tailwind.admin.config.js) and never uses these tokens.
 */
const token = (name, fallback) => fallback
    ? `rgb(var(--t-${name}, ${fallback}) / <alpha-value>)`
    : `rgb(var(--t-${name}) / <alpha-value>)`;
const shades = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
const scale = (prefix) => Object.fromEntries(shades.map((s) => [s, token(`${prefix}-${s}`)]));
const hexToRgb = (hex) => hex.replace('#', '').match(/.{2}/g).map((h) => parseInt(h, 16)).join(' ');

const statusNames = ['red', 'green', 'blue', 'amber', 'yellow', 'purple', 'rose', 'cyan', 'emerald', 'indigo', 'pink', 'gray', 'fuchsia', 'slate', 'sky', 'teal', 'lime', 'violet'];
const statusText = Object.fromEntries(statusNames.map((name) => [name, {
    ...twColors[name],
    ...Object.fromEntries([100, 200, 300, 400, 500].map((s) => [s, token(`text-${name}-${s}`, hexToRgb(twColors[name][s]))])),
}]));

const semantic = {
    canvas: token('canvas'),
    surface: token('surface'),
    raised: token('raised'),
    line: token('line'),
    ink: token('ink'),
    muted: token('muted'),
    accent: token('accent'),
    'accent-strong': token('accent-strong'),
    'on-accent': token('on-accent'),
    highlight: token('highlight'),
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './modules/*/resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['var(--t-font-sans, "Manrope Variable")', ...defaultTheme.fontFamily.sans],
                brshape: ['var(--t-font-sans, "Manrope Variable")', ...defaultTheme.fontFamily.sans],
                chakra: ['var(--t-font-sans, "Manrope Variable")', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                theme: 'var(--t-radius, 1rem)',
            },
            colors: {
                ...semantic,
                zinc: scale('zinc'),
                orange: scale('orange'),
                white: token('white'),
            },
            textColor: {
                ...statusText,
                orange: scale('orange-text'),
            },
            ringColor: { orange: scale('orange-text') },
            outlineColor: { orange: scale('orange-text') },
        },
    },

    plugins: [forms],
};
