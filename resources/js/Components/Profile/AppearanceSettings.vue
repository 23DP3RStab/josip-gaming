<script setup>
import { useI18n } from 'vue-i18n';
import { useTheme } from '@/Composables/useTheme';

const { locale, t } = useI18n();
const { theme, setTheme } = useTheme();

const changeLanguage = (lang) => {
    locale.value = lang;
    localStorage.setItem('locale', lang);
};
</script>

<template>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <section class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm">
            <h2 class="text-base font-bold mb-4 text-app-text">{{ t('settings.theme') }}</h2>
            <div class="inline-flex p-1 rounded-xl bg-app-bg border border-app-border gap-1">
                <button
                    type="button"
                    :class="[
                        'px-5 py-2 rounded-lg font-bold text-xs uppercase transition',
                        theme === 'light'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-app-muted hover:text-app-text',
                    ]"
                    @click="setTheme('light')"
                >
                    {{ t('settings.theme_light') }}
                </button>
                <button
                    type="button"
                    :class="[
                        'px-5 py-2 rounded-lg font-bold text-xs uppercase transition',
                        theme === 'dark'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-app-muted hover:text-app-text',
                    ]"
                    @click="setTheme('dark')"
                >
                    {{ t('settings.theme_dark') }}
                </button>
            </div>
        </section>

        <section class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm">
            <h2 class="text-base font-bold mb-4 text-app-text">{{ t('settings.language') }}</h2>
            <div class="inline-flex p-1 rounded-xl bg-app-bg border border-app-border gap-1">
                <button
                    type="button"
                    :class="[
                        'px-5 py-2 rounded-lg font-bold text-xs uppercase transition',
                        locale === 'en'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-app-muted hover:text-app-text',
                    ]"
                    @click="changeLanguage('en')"
                >
                    English
                </button>
                <button
                    type="button"
                    :class="[
                        'px-5 py-2 rounded-lg font-bold text-xs uppercase transition',
                        locale === 'lv'
                            ? 'bg-blue-600 text-white shadow-sm'
                            : 'text-app-muted hover:text-app-text',
                    ]"
                    @click="changeLanguage('lv')"
                >
                    Latviešu
                </button>
            </div>
        </section>
    </div>
</template>
