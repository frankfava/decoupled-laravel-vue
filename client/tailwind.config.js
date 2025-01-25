import defaultTheme from 'tailwindcss/defaultTheme';
import shadesOf from './tailwind-shades';

export default {
    darkMode: 'class',
    content: [
        "./index.html",
        './src/**/*.{html,js,vue}'
    ],
    theme: {
        extend: {
            colors: {
                default: 'var(--aw-color-text-default)',
                muted: 'var(--aw-color-text-muted)',
                primary: shadesOf('#04064A', { useVarName: 'primary' }),
                secondary: shadesOf('#1B374F', { useVarName: 'secondary' }),
                accent: shadesOf('#b7ac63', { useVarName: 'accent' }),
            },
            fontFamily: {
                sans: ['var(--aw-font-sans, ui-sans-serif)', ...defaultTheme.fontFamily.sans],
                serif: ['var(--aw-font-serif, ui-serif)', ...defaultTheme.fontFamily.serif],
                heading: ['var(--aw-font-heading, ui-sans-serif)', ...defaultTheme.fontFamily.sans],
            },
            animation: {
                fade: 'fadeInUp 1s both',
            },
            keyframes: {
                fadeInUp: {
                    '0%': { opacity: 0, transform: 'translateY(2rem)' },
                    '100%': { opacity: 1, transform: 'translateY(0)' },
                },
            },
        },
    },
    plugins: [
        function ({ addBase, theme }) {
            function extractColorVars(colorObj, colorGroup = '') {
                return Object.keys(colorObj).reduce((vars, colorKey) => {
                    const value = colorObj[colorKey];
                    const cssVariable =
                        colorKey === 'DEFAULT' ? `--color${colorGroup}` : `--color${colorGroup}-${colorKey}`;

                    const newVars =
                        typeof value === 'string' ? { [cssVariable]: value } : extractColorVars(value, `-${colorKey}`);

                    return { ...vars, ...newVars };
                }, {});
            }
            addBase({
                ':root': extractColorVars(theme('colors')),
            });
        },
    ],
};
