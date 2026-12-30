import 'iconify-icon';
import { createApp, h, type DefineComponent } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { createAppI18n } from './i18n';
import type { Locale } from './types';

const appName = import.meta.env.VITE_APP_NAME || 'NuvemVault';

createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const initialLocale = ((props.initialPage.props as Record<string, unknown>).locale as Locale) || 'pt-BR';
        const initialTheme = (props.initialPage.props as Record<string, unknown>).theme as string;
        if (initialTheme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        const i18n = createAppI18n(initialLocale);

        router.on('navigate', (event) => {
            const pageProps = event.detail.page.props as Record<string, unknown>;
            if (pageProps.locale) {
                i18n.global.locale.value = pageProps.locale as Locale;
            }
            if (pageProps.theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else if (pageProps.theme === 'light') {
                document.documentElement.classList.remove('dark');
            }
        });

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(i18n)
            .mount(el);
    },
    progress: {
        color: '#0037B0',
    },
});
