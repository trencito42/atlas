import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Admin Control Panel design system.
 *
 * Built into its own bundle (resources/admin/admin.css) and never mixed with
 * public theme assets, so a broken or customised community theme cannot affect
 * administration. Colours come from --acp-* CSS variables defined in admin.css.
 */
export default {
    content: [
        './resources/views/admin/**/*.blade.php',
        './resources/views/components/acp/**/*.blade.php',
        './resources/views/components/admin/**/*.blade.php',
        './resources/views/components/admin-layout.blade.php',
        './resources/views/components/*.blade.php',
        './resources/admin/**/*.js',
        './modules/*/resources/views/admin/**/*.blade.php',
        './app/Platform/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Manrope Variable', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                acp: {
                    bg: 'rgb(var(--acp-bg) / <alpha-value>)',
                    surface: 'rgb(var(--acp-surface) / <alpha-value>)',
                    raised: 'rgb(var(--acp-raised) / <alpha-value>)',
                    border: 'rgb(var(--acp-border) / <alpha-value>)',
                    text: 'rgb(var(--acp-text) / <alpha-value>)',
                    muted: 'rgb(var(--acp-muted) / <alpha-value>)',
                    accent: 'rgb(var(--acp-accent) / <alpha-value>)',
                    'accent-ink': 'rgb(var(--acp-accent-ink) / <alpha-value>)',
                    info: 'rgb(var(--acp-info) / <alpha-value>)',
                    success: 'rgb(var(--acp-success) / <alpha-value>)',
                    warning: 'rgb(var(--acp-warning) / <alpha-value>)',
                    danger: 'rgb(var(--acp-danger) / <alpha-value>)',
                },
            },
            borderRadius: {
                acp: '0.625rem',
            },
        },
    },
    plugins: [forms],
};
