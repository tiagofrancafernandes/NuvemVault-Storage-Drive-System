import { createI18n } from 'vue-i18n';
import ptBR from './pt-BR.json';
import enUS from './en-US.json';
import type { Locale } from '@/types';

export function createAppI18n(locale: Locale = 'pt-BR') {
    return createI18n({
        legacy: false,
        locale,
        fallbackLocale: 'pt-BR',
        messages: {
            'pt-BR': ptBR,
            'en-US': enUS,
        },
    });
}
