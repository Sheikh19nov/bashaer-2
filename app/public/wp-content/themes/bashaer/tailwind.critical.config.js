/** @type {import('tailwindcss').Config} */
const base = require('./tailwind.config.js');

module.exports = {
  ...base,
  content: [
    './header.php',
    './template-parts/announcement-bar.php',
    './template-parts/hero.php',
    './template-parts/search-form-product.php',
    './inc/icons.php',
  ],
  corePlugins: {
    preflight: false,
  },
};
