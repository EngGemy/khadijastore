import type { Config } from "tailwindcss";

const config: Config = {
  content: [
    "./components/**/*.{js,ts,jsx,tsx,mdx}",
    "./app/**/*.{js,ts,jsx,tsx,mdx}",
  ],
  theme: {
    extend: {
      colors: {
        sanad: {
          // Same values as the CSS variables in globals.css (hex so Tailwind opacity modifiers work).
          green: "#1F4D3A",
          leaf: "#6FA35B",
          gold: "#C9A24A",
          "gold-deep": "#8A6612",
          cream: "#F7F3EA",
          ink: "#1B1B1B",
        },
      },
      fontFamily: {
        cairo: ["var(--font-cairo)", "system-ui", "sans-serif"],
        tajawal: ["var(--font-tajawal)", "system-ui", "sans-serif"],
      },
      boxShadow: {
        soft: "0 8px 30px -12px rgba(31, 77, 58, 0.25)",
        card: "0 2px 14px -4px rgba(27, 27, 27, 0.12)",
      },
    },
  },
  plugins: [],
};
export default config;
