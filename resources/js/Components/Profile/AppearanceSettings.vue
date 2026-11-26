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
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <section class="bg-app-sidebar p-6 rounded-2xl border border-app-border shadow-xl">
            <h2 class="text-lg font-bold mb-4 text-app-text">{{ t('settings.theme') }}</h2>
            <div class="flex space-x-3">
                <button
                    type="button"
                    :class="[
                        'px-6 py-2 rounded-lg font-black text-[10px] uppercase transition',
                        theme === 'light'
                            ? 'bg-blue-600 text-white shadow-lg'
                            : 'bg-app-bg text-app-text opacity-60 hover:opacity-100',
                    ]"
                    @click="setTheme('light')"
                >
                    {{ t('settings.theme_light') }}
                </button>
                <button
                    type="button"
                    :class="[
                        'px-6 py-2 rounded-lg font-black text-[10px] uppercase transition',
                        theme === 'dark'
                            ? 'bg-blue-600 text-white shadow-lg'
                            : 'bg-app-bg text-app-text opacity-60 hover:opacity-100',
                    ]"
                    @click="setTheme('dark')"
                >
                    {{ t('settings.theme_dark') }}
                </button>
            </div>
        </section>

        <section class="bg-app-sidebar p-6 rounded-2xl border border-app-border shadow-xl">
            <h2 class="text-lg font-bold mb-4 text-app-text">{{ t('settings.language') }}</h2>
            <div class="flex space-x-3">
                <button
                    type="button"
                    :class="[
                        'px-6 py-2 rounded-lg font-black text-[10px] uppercase transition',
                        locale === 'en'
                            ? 'bg-blue-600 text-white shadow-lg'
                            : 'bg-app-bg text-app-text opacity-60 hover:opacity-100',
                    ]"
                    @click="changeLanguage('en')"
                >
                    ENGLISH
                </button>
                <button
                    type="button"
                    :class="[
                        'px-6 py-2 rounded-lg font-black text-[10px] uppercase transition',
                        locale === 'lv'
                            ? 'bg-blue-600 text-white shadow-lg'
                            : 'bg-app-bg text-app-text opacity-60 hover:opacity-100',
                    ]"
                    @click="changeLanguage('lv')"
                >
                    LATVIEŠU
                </button>
            </div>
        </section>
    </div>
</template>
