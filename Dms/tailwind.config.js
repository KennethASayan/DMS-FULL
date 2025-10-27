/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./index.html",
    "./src/**/*.{vue,js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
      },
      keyframes: {
        'toast-slide-in': {
          'from': { transform: 'translateX(100%)', opacity: '0' },
          'to': { transform: 'translateX(0)', opacity: '1' },
        },
        'toast-slide-out': {
          'from': { transform: 'translateX(0)', opacity: '1' },
          'to': { transform: 'translateX(100%)', opacity: '0' },
        },
        'swipe-out': {
          'from': { transform: 'translateX(var(--reka-toast-swipe-end-x))' },
          'to': { transform: 'translateX(100%)' },
        },
      },
      animation: {
        'toast-slide-in': 'toast-slide-in 0.4s ease-out',
        'toast-slide-out': 'toast-slide-out 0.4s ease-in',
        'swipe-out': 'swipe-out 0.2s ease-out',
      },
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
  ],
}
