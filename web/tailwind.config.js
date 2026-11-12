/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './app/Filament/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                'bps-blue': '#005596',
                'bps-navy': '#003366',
                'bps-sky': '#0093DD',
                'bps-green': '#6CBE45',
                'bps-orange': '#F7941E',
            },
            fontFamily: {
                sans: ['Plus Jakarta Sans', 'Geist', 'sans-serif'],
                mono: ['JetBrains Mono', 'Geist Mono', 'monospace'],
            },
        },
    },
    plugins: [],
};
