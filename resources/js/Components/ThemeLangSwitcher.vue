<script setup>
import { useI18n } from 'vue-i18n';
import { useTheme } from '@/Composables/useTheme';

const { locale, t } = useI18n();
const { theme, toggleTheme } = useTheme();

const toggleLanguage = () => {
    const next = locale.value === 'en' ? 'lv' : 'en';
    locale.value = next;
    localStorage.setItem('locale', next);
};
</script>

<template>
    <div class="inline-flex items-center gap-1.5">
        <button
            type="button"
            class="inline-flex items-center justify-center h-8 px-2.5 rounded-lg border border-app-border bg-app-surface text-[11px] font-black uppercase text-app-muted hover:text-app-text hover:border-blue-500/50 transition"
            :title="t('settings.language')"
            @click="toggleLanguage"
        >
            {{ locale.toUpperCase() }}
        </button>

        <button
            type="button"
            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-app-border bg-app-surface text-app-muted hover:text-app-text hover:border-blue-500/50 transition"
            :title="theme === 'dark' ? t('settings.theme_light') : t('settings.theme_dark')"
            @click="toggleTheme"
        >
            <svg
                v-if="theme === 'dark'"
                class="w-4 h-4"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
            </svg>
            <svg
                v-else
                class="w-4 h-4"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
            </svg>
        </button>
    </div>
</template>
