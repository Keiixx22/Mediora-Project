module.exports = {
  ...require('./public/js/tailwind-config.js'),
  content: ['./resources/views/**/*.blade.php', './public/js/*.js', './app/**/*.php'],
  plugins: [require('@tailwindcss/forms'), require('@tailwindcss/container-queries')],
};
