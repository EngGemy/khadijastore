import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // `hover:` only on devices that can really hover: no "stuck" hover states after a tap on mobile
    future: { hoverOnlyWhenSupported: true },
    content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js'],
    theme: {
        container: { center: true, padding: { DEFAULT: '1rem', md: '1.5rem' }, screens: { '2xl': '1200px' } },
        extend: {
            colors: {
                night: { DEFAULT: '#0E1A07', 800: '#13210A', 700: '#16260C', 600: '#1E3410' },
                leaf: { DEFAULT: '#2C4702', 600: '#3E6110', 400: '#7FA33A' },
                cream: { DEFAULT: '#F9F0DF', 200: '#EFE5CF', 300: '#E6DCC6', 400: '#D8CFBA' },
                gold: { DEFAULT: '#D9A441', light: '#F2CD7E' },
                clay: '#8B2E1F',
                ink: '#1A1A14',
                wa: '#25D366',
            },
            fontFamily: {
                display: ['Alexandria', 'sans-serif'],
                sans: ['"IBM Plex Sans Arabic"', 'system-ui', 'sans-serif'],
            },
            borderRadius: { '4xl': '2rem' },
            keyframes: {
                kenburns: { from: { transform: 'scale(1.04)' }, to: { transform: 'scale(1.2) translate(-12px,-14px)' } },
                rise: { from: { opacity: 0, transform: 'translateY(24px)' }, to: { opacity: 1, transform: 'none' } },
                marquee: { to: { transform: 'translateX(50%)' } },
                shine: { '0%': { transform: 'translateX(120%) skewX(-20deg)' }, '60%,100%': { transform: 'translateX(-220%) skewX(-20deg)' } },
                ring: { '0%,100%': { boxShadow: '0 0 0 0 rgba(217,164,65,.5)' }, '50%': { boxShadow: '0 0 0 14px rgba(217,164,65,0)' } },
                sheet: { from: { transform: 'translateY(100%)' }, to: { transform: 'none' } },
                pop: { '0%': { transform: 'scale(0)' }, '70%': { transform: 'scale(1.12)' }, '100%': { transform: 'scale(1)' } },
            },
            animation: {
                kenburns: 'kenburns 12s ease-in-out infinite alternate',
                rise: 'rise .8s cubic-bezier(.2,.8,.2,1) both',
                marquee: 'marquee 30s linear infinite',
                shine: 'shine 3.2s ease-in-out infinite',
                ring: 'ring 2.2s infinite',
                sheet: 'sheet .4s cubic-bezier(.2,.8,.2,1) both',
                pop: 'pop .6s cubic-bezier(.2,.9,.3,1.2) both',
            },
        },
    },
    plugins: [forms],
};
