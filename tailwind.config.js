import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/*
 * Warna brand Sobat Top Up.
 * Ganti nilai di sini kalau mau mengubah warna seluruh situs sekaligus.
 */
const ink = {
    // "Tinta": teks, latar gelap, tombol utama
    50: '#F4F3F9',
    100: '#ECEAF4',
    200: '#E0DDEC',
    300: '#C7C3DA',
    400: '#A29DBC',
    500: '#7B769A',
    600: '#5B5580',
    700: '#433D68',
    800: '#2C2750',
    900: '#1B1736',
    950: '#110E24',
};

const sobat = {
    // "Kuning Sobat": warna permata maskot, tombol beli, sorotan
    50: '#FFF9E8',
    100: '#FFF1C7',
    200: '#FFE38A',
    300: '#FFD966',
    400: '#FFD04F',
    500: '#FFC83D',
    600: '#F0AD12',
    700: '#B98300',
    800: '#8A6100',
    900: '#5C4100',
};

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
                // Plus Jakarta Sans: huruf karya foundry Indonesia (Tokotype)
                sans: ['"Plus Jakarta Sans Variable"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink,
                sobat,
                // Komponen bawaan Breeze memakai gray & indigo:
                // diarahkan ke "tinta" supaya semua halaman senada.
                gray: ink,
                indigo: ink,
            },
            boxShadow: {
                // Bayangan tegas ala tombol arcade, ciri khas Sobat Top Up
                arcade: '4px 4px 0 0 #1B1736',
                'arcade-sm': '2px 2px 0 0 #1B1736',
            },
        },
    },

    plugins: [forms],
};
