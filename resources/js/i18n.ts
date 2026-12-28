import { createI18n } from 'vue-i18n';
import en from './lang/en';
import sk from './lang/sk';

export const i18n = createI18n({
    legacy: false,
    locale: 'sk',
    fallbackLocale: 'sk',
    pluralRules: {
        // Slovak forms: 1 faktúra | 2-4 faktúry | 0 and 5+ faktúr
        sk: (count: number) => (count === 1 ? 0 : count >= 2 && count <= 4 ? 1 : 2),
    },
    messages: { en, sk },
});
