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
                // Quiet Apothecary: soft moss, cool parchment, muted turmeric — easy on Arabic reading.
                // Keep hex so Tailwind opacity modifiers (bg-cream/10) work; CSS vars mirror these in app.css.
                night: { DEFAULT: '#141F16', 800: '#1A2A1D', 700: '#223528', 600: '#2C4032' },
                leaf: { DEFAULT: '#3A5A2E', 600: '#4A7040', 400: '#6F9155' },
                cream: { DEFAULT: '#F2F0EA', 50: '#F2F0EA', 200: '#E5E2D8', 300: '#D6D2C6', 400: '#C4BFB0' },
                gold: { DEFAULT: '#B8863A', light: '#C9A55C' },
                clay: '#A14B42',
                rose: { DEFAULT: '#C47A8A', soft: '#E8B4C0', blush: '#F6E8EC', deep: '#8F5463' },
                ink: '#1A221C',
                muted: '#667066',
                wa: '#25D366',
            },
            fontFamily: {
                display: ['Cairo', 'sans-serif'],
                sans: ['"IBM Plex Sans Arabic"', 'system-ui', 'sans-serif'],
            },
            borderRadius: { '4xl': '2rem', card: '20px' },
            maxWidth: { store: '1200px' },
            boxShadow: {
                card: '0 2px 14px -4px rgba(20, 31, 22, 0.10)',
                soft: '0 10px 28px -14px rgba(20, 31, 22, 0.22)',
            },
            keyframes: {
                kenburns: { from: { transform: 'scale(1.04)' }, to: { transform: 'scale(1.2) translate(-12px,-14px)' } },
                rise: { from: { opacity: 0, transform: 'translateY(24px)' }, to: { opacity: 1, transform: 'none' } },
                marquee: { to: { transform: 'translateX(50%)' } },
                shine: { '0%': { transform: 'translateX(120%) skewX(-20deg)' }, '60%,100%': { transform: 'translateX(-220%) skewX(-20deg)' } },
                ring: { '0%,100%': { boxShadow: '0 0 0 0 rgba(184,134,58,.4)' }, '50%': { boxShadow: '0 0 0 14px rgba(184,134,58,0)' } },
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
