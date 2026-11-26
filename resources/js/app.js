import '../css/app.css';
import './bootstrap.js';

import { createInertiaApp } from '@inertiajs/vue3';
import { createPinia } from 'pinia';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import { createI18n } from 'vue-i18n';

import en from './Locales/en.json';
import lv from './Locales/lv.json';
import { initTheme } from './Composables/useTheme';

const appName = import.meta.env.VITE_APP_NAME || 'Josip Gaming';
const pinia = createPinia();

const i18n = createI18n({
    legacy: false,
    locale: localStorage.getItem('locale') || 'lv',
    fallbackLocale: 'en',
    messages: { en, lv },
});

initTheme();

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(pinia)
            .use(i18n)
            .mount(el);
    },
    progress: {
        color: '#2563EB',
    },
});
