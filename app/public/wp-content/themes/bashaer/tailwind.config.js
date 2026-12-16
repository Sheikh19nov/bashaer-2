/** @type {import('tailwindcss').Config} */

/*
 * Every colour resolves to a token in src/css/tokens.css. color-mix keeps the
 * opacity modifiers (bg-paper/80, border-ink/15) working on OKLCH tokens.
 */
const token = ( name ) => ( { opacityValue } ) =>
  opacityValue === undefined || opacityValue === '1'
    ? `var(${ name })`
    : `color-mix(in oklab, var(${ name }) calc(${ opacityValue } * 100%), transparent)`;

module.exports = {
  content: [
    './**/*.php',
    './src/js/**/*.js',
    '!./node_modules/**'
  ],
  safelist: [
    // WooCommerce emits these from PHP we do not scan
    'woocommerce-message', 'woocommerce-error', 'woocommerce-info',
    'woocommerce-NoticeGroup', 'screen-reader-text', 'showing_message',
    'added_to_cart', 'loading', 'processing',
    'woocommerce-product-gallery', 'woocommerce-product-gallery__trigger',
    'woocommerce-product-gallery__image', 'woocommerce-tabs',
    'woocommerce-Tabs-panel',
    // Body and panel classes WooCommerce and core print on cart, checkout, account and 404
    'woocommerce-cart', 'woocommerce-checkout', 'woocommerce-account', 'error-404',
    'cart_totals', 'payment_box', 'widget-title', 'woocommerce-billing-fields',
    'woocommerce-shipping-fields', 'woocommerce-additional-fields',
    { pattern: /^bsh-(badge|btn|input|sheet|toast|reveal)/ }
  ],
  theme: {
    container: { center: true, padding: '1rem', screens: { '2xl': '1280px' } },
    borderRadius: {
      none: '0',
      sm: '2px',
      DEFAULT: 'var(--radius-card)',
      md: 'var(--radius-card)',
      lg: 'var(--radius-card)',
      xl: 'var(--radius-card)',
      '2xl': 'var(--radius-card)',
      '3xl': 'var(--radius-card)',
      '4xl': 'var(--radius-card)',
      pill: 'var(--radius-pill)',
      full: '9999px'
    },
    extend: {
      colors: {
        ink:    token( '--color-ink' ),
        'ink-2': token( '--color-ink-2' ),
        paper:  token( '--color-paper' ),
        'paper-hi': token( '--color-paper-hi' ),
        muted:  token( '--color-muted' ),
        line:   token( '--color-rule' ),
        wash:   token( '--color-paper-2' ),
        sand:   token( '--color-paper-3' ),
        sale:   token( '--color-error' ),
        accent: {
          DEFAULT: token( '--color-accent' ),
          dark:    token( '--color-focus' ),
          soft:    token( '--color-accent-soft' ),
          ink:     token( '--color-accent-ink' )
        },
        ok:     token( '--color-success' ),
        wa:     token( '--color-whatsapp' ),
        'wa-ink': token( '--color-whatsapp-ink' )
      },
      fontFamily: {
        sans:    [ 'var(--font-body)' ],
        display: [ 'var(--font-display)' ]
      },
      aspectRatio: { product: '1 / 1', lot: '4 / 5' },
      maxWidth: { prose: '68ch', 'screen-xl': 'var(--container)' },
      boxShadow: {
        soft: 'var(--shadow-hair)',
        lift: 'var(--shadow-sheet)',
        ring: 'var(--shadow-hair)',
        bar:  'var(--shadow-bar)'
      },
      transitionTimingFunction: {
        out:      'var(--ease-out)',
        in:       'var(--ease-in)',
        'in-out': 'var(--ease-in-out)'
      },
      transitionDuration: {
        micro: 'var(--dur-micro)',
        short: 'var(--dur-short)',
        long:  'var(--dur-long)'
      },
      keyframes: {
        'bsh-fade-up': {
          '0%':   { opacity: '0', transform: 'translateY(8px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' }
        },
        'bsh-slide-right': {
          '0%':   { transform: 'translateX(100%)' },
          '100%': { transform: 'translateX(0)' }
        },
        'bsh-fade': {
          '0%':   { opacity: '0' },
          '100%': { opacity: '1' }
        },
        'bsh-pop': {
          '0%':   { transform: 'scale(1)' },
          '40%':  { transform: 'scale(1.18)' },
          '100%': { transform: 'scale(1)' }
        },
        'bsh-marquee': {
          '0%':   { transform: 'translateX(0)' },
          '100%': { transform: 'translateX(-50%)' }
        },
        'bsh-shimmer': {
          '0%':   { opacity: '1' },
          '50%':  { opacity: '0.55' },
          '100%': { opacity: '1' }
        }
      },
      animation: {
        'fade-up':     'bsh-fade-up 600ms var(--ease-out) both',
        'slide-right': 'bsh-slide-right var(--dur-long) var(--ease-out) both',
        fade:          'bsh-fade var(--dur-short) var(--ease-out) both',
        pop:           'bsh-pop var(--dur-long) var(--ease-out)',
        marquee:       'bsh-marquee 48s linear infinite',
        shimmer:       'bsh-shimmer 1.4s var(--ease-in-out) infinite'
      }
    }
  },
  plugins: [ require('@tailwindcss/forms') ]
}
