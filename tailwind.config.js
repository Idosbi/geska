import defaultTheme from 'tailwindcss/defaultTheme';
import colors from 'tailwindcss/colors';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Couleur de marque GesKa (orange de la maquette : dégradé
                // #f97316 → #ea580c). Utiliser brand-* plutôt que orange-*
                // pour pouvoir la changer en un seul endroit.
                brand: colors.orange,
            },
        },
    },

    plugins: [forms],
};
