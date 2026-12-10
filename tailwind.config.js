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
        // Konsep Warna Utama LMS Eduva - Modern Educational SaaS
        page: '#F8FAFC',
        card: '#FFFFFF',
        'card-border': '#E2E8F0',
        border: '#E2E8F0',

        // Tipografi
        'text-main': '#0F172A',
        'text-secondary': '#64748B',
        'text-muted': '#64748B',

        // Warna Utama & Aksen Eduva (Modern Blue / Indigo + Cyan)
        primary: {
          DEFAULT: '#2563EB',
          hover: '#1D4ED8',
          dark: '#1E40AF',
          light: '#EFF6FF',
          50: '#EFF6FF',
          100: '#DBEAFE',
          500: '#3B82F6',
          600: '#2563EB',
          700: '#1D4ED8',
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
        background: '#F8FAFC',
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
