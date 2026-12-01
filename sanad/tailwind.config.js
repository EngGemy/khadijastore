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
                // Keep hex so Tailwind opacity modifiers (bg-cream/10) work; CSS vars mirror these in app.css.
                night: { DEFAULT: '#0E1A07', 800: '#13210A', 700: '#16260C', 600: '#1E3410' },
                leaf: { DEFAULT: '#2F4A10', 600: '#3E6110', 400: '#7FA33A' },
                cream: { DEFAULT: '#FBF4E6', 50: '#FBF4E6', 200: '#EFE5CF', 300: '#E6DCC6', 400: '#D8CFBA' },
                gold: { DEFAULT: '#E8A33D', light: '#F2CD7E' },
                clay: '#B23A2E',
                ink: '#1E2A14',
                muted: '#7A7462',
                wa: '#25D366',
            },
            fontFamily: {
                display: ['Alexandria', 'sans-serif'],
                sans: ['"IBM Plex Sans Arabic"', 'system-ui', 'sans-serif'],
            },
            borderRadius: { '4xl': '2rem', card: '20px' },
            maxWidth: { store: '1200px' },
            boxShadow: {
                card: '0 2px 14px -4px rgba(14, 26, 7, 0.12)',
                soft: '0 8px 30px -12px rgba(14, 26, 7, 0.28)',
            },
            keyframes: {
                kenburns: { from: { transform: 'scale(1.04)' }, to: { transform: 'scale(1.2) translate(-12px,-14px)' } },
                rise: { from: { opacity: 0, transform: 'translateY(24px)' }, to: { opacity: 1, transform: 'none' } },
                marquee: { to: { transform: 'translateX(50%)' } },
                shine: { '0%': { transform: 'translateX(120%) skewX(-20deg)' }, '60%,100%': { transform: 'translateX(-220%) skewX(-20deg)' } },
                ring: { '0%,100%': { boxShadow: '0 0 0 0 rgba(232,163,61,.5)' }, '50%': { boxShadow: '0 0 0 14px rgba(232,163,61,0)' } },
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
