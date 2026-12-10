/** @type {import('tailwindcss').Config} */
export default {
  darkMode: 'class',
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {
      colors: {
        slate: {
          50: '#f8f7f4', 100: '#f1f0ec', 200: '#e1e0da', 300: '#cccbc5',
          400: '#a5a59f', 500: '#71716c', 600: '#565653', 700: '#41413e',
          800: '#333331', 900: '#252524', 950: '#191919',
        },
        // Konsep Warna Utama LMS Eduva - Modern Educational SaaS
        page: '#F8F7F4',
        card: '#FFFFFF',
        'card-border': '#DFDFDA',
        border: '#DFDFDA',

        // Tipografi
        'text-main': '#252522',
        'text-secondary': '#65655F',
        'text-muted': '#65655F',

        // Warna Utama & Aksen Eduva (Terakota)
        primary: {
          DEFAULT: '#924A2E',
          hover: '#783C25',
          dark: '#683320',
          light: '#FAF0E8',
          50: '#FAF0E8',
          100: '#EFD7C6',
          500: '#A85B38',
          600: '#924A2E',
          700: '#783C25',
        },
        cyan: {
          50: '#ECFEFF',
          100: '#CFFAFE',
          500: '#06B6D4',
          600: '#0891B2',
        },
        
        // Palet Kategori & Aktivitas Eduva
        eduva: {
          green: '#32865B',
          'green-bg': '#E0F0E6',
          'green-border': '#C4E4CF',
          teal: '#419D98',
          'teal-bg': '#DDF1F0',
          'teal-border': '#BDE3E1',
          orange: '#B8873E',
          'orange-bg': '#FCEAD9',
          'orange-border': '#F8D5B5',
          purple: '#895EB5',
          'purple-bg': '#EEE5F8',
          'purple-border': '#DDCBEF',
          blue: '#438FCE',
          'blue-bg': '#DFEAF9',
          'blue-border': '#C3DAF5',
          indigo: '#5B68BE',
          'indigo-bg': '#E7E8F8',
          'indigo-border': '#CDD2F4',
          red: '#C54B4B',
          'red-bg': '#FDF0F0',
          'red-border': '#F8D5D5',
        },

        // Backward compatibility
        accent: '#06B6D4',
        background: '#F8F7F4',
      },
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', 'Inter', 'sans-serif'],
      },
      boxShadow: {
        'subtle': '0 1px 2px 0 rgba(38, 52, 69, 0.04)',
        'card': '0 2px 4px 0 rgba(38, 52, 69, 0.03), 0 1px 2px 0 rgba(38, 52, 69, 0.02)',
        'dropdown': '0 10px 25px -5px rgba(38, 52, 69, 0.08), 0 8px 10px -6px rgba(38, 52, 69, 0.04)',
      }
    },
  },
  plugins: [],
}
