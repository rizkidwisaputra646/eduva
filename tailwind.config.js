// Separate ink from fill: badges need lighter text and darker surfaces at night.
const families = {
  info: ["blue","sky","cyan","teal"],
  success: ["green","emerald"],
  warning: ["amber","orange","yellow"],
  danger: ["red","rose"],
  note: ["purple","violet","indigo"],
};
const themed = name => 'rgb(var(--' + name + ') / <alpha-value>)';
const neutralText = {
  400: themed('muted-ink'), 500: themed('muted-ink'),
  600: themed('secondary-ink'), 700: themed('strong-ink'),
  800: 'var(--eduva-text-main)', 900: 'var(--eduva-text-main)',
};
function statusColors(roles) {
  return Object.fromEntries(Object.entries(families).flatMap(([tone, colors]) =>
    colors.map(color => [color, Object.fromEntries(Object.entries(roles).map(
      ([shade, role]) => [shade, themed(tone + '-' + role)]
    ))])
  ));
}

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
      backgroundColor: {
        ...statusColors({ 50: 'soft', 100: 'tint', 200: 'tint' }),
        gray: { 50: themed('surface-soft'), 100: themed('surface-tint'), 200: themed('surface-tint') },
        slate: { 50: themed('surface-soft'), 100: themed('surface-tint') },
        primary: { 50: themed('brand-soft'), 100: themed('brand-soft') },
      },
      textColor: {
        ...statusColors({ 500: 'ink', 600: 'ink', 700: 'ink', 800: 'ink', 900: 'ink', 950: 'ink' }),
        gray: neutralText,
        slate: neutralText,
        primary: { DEFAULT: themed('primary-ink'), 700: themed('primary-ink'), hover: 'var(--eduva-text-main)', dark: 'var(--eduva-text-main)' },
      },
      borderColor: {
        ...statusColors({ 100: 'line', 200: 'line', 300: 'line' }),
        gray: { 100: themed('surface-line'), 200: themed('surface-line'), 300: themed('surface-line') },
      },
      colors: {
        gray: { 800: '#292a28', 900: '#20211f' },
        emerald: { 600: '#087653', 700: '#065f46' },
        amber: { 600: '#985508', 700: '#804308' },
        slate: {
          50: '#f6f6f3', 100: '#f1f0ec', 200: '#e1e0da', 300: '#cccbc5',
          400: '#a5a59f', 500: '#71716c', 600: '#565653', 700: '#41413e',
          800: '#363834', 900: '#292a28', 950: '#20211f',
        },
        // Konsep Warna Utama LMS Eduva - Modern Educational SaaS
        page: '#F6F6F3',
        card: '#FFFFFF',
        'card-border': '#DFDFDA',
        border: '#DFDFDA',

        // Tipografi
        'text-main': '#252522',
        'text-secondary': '#65655F',
        'text-muted': '#65655F',

        // Warna Utama & Aksen Eduva (Grafit dan sage)
        primary: {
          DEFAULT: '#414c42',
          hover: '#303a31',
          dark: '#29342a',
          light: '#edf0ea',
          50: '#edf0ea',
          100: '#dce3d8',
          500: '#526153',
          600: '#414c42',
          700: '#303a31',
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
        background: '#F6F6F3',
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
