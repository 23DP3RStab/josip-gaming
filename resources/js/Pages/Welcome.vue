<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ThemeLangSwitcher from '@/Components/ThemeLangSwitcher.vue';

const { t } = useI18n();

defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
    gamesCount: { type: Number, default: 0 },
});
</script>

<template>
    <Head title="Welcome" />
    <div class="min-h-screen bg-app-bg text-app-text font-sans selection:bg-blue-500 transition-colors duration-300">
        <nav class="px-6 py-5 flex justify-between items-center max-w-6xl mx-auto">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center font-black text-lg text-white shadow-lg shadow-blue-600/25">
                    JG
                </div>
                <span class="text-xl font-black tracking-tight uppercase">Josip Gaming</span>
            </div>

            <div class="flex items-center gap-4">
                <ThemeLangSwitcher />

                <div v-if="canLogin" class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-sm"
                    >
                        {{ t('auth.dashboard') }}
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="px-3.5 py-2 text-xs font-bold text-app-muted hover:text-app-text transition uppercase"
                        >
                            {{ t('auth.login') }}
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="px-5 py-2 bg-blue-600 text-white rounded-xl text-xs font-black hover:bg-blue-700 transition shadow-lg shadow-blue-600/20 uppercase"
                        >
                            {{ t('auth.register') }}
                        </Link>
                    </template>
                </div>
            </div>
        </nav>

        <main class="max-w-6xl mx-auto px-6 pt-16 pb-24 flex flex-col items-center text-center">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 bg-blue-600/10 border border-blue-500/25 rounded-full text-blue-500 text-[11px] font-bold uppercase tracking-widest mb-6">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-500" />
                <span>{{ t('auth.welcome_badge') }}</span>
                <span v-if="gamesCount > 0" class="text-app-muted">·</span>
                <span v-if="gamesCount > 0">{{ t('auth.games_badge', { count: gamesCount }) }}</span>
            </div>

            <h1 class="text-4xl sm:text-6xl md:text-7xl font-black tracking-tight mb-6 max-w-4xl leading-[1.05] text-app-text">
                {{ t('auth.welcome_title') }}
            </h1>

            <p class="text-app-muted text-base sm:text-lg max-w-2xl mb-10 leading-relaxed">
                {{ t('auth.welcome_subtitle') }}
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3">
                <Link
                    :href="$page.props.auth.user ? route('dashboard') : route('register')"
                    class="px-8 py-3.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black text-sm uppercase tracking-wider transition shadow-xl shadow-blue-600/25"
                >
                    {{ t('auth.get_started') }}
                </Link>
                <Link
                    v-if="!$page.props.auth.user && canLogin"
                    :href="route('login')"
                    class="px-8 py-3.5 bg-app-surface hover:border-blue-500/50 border border-app-border text-app-text rounded-xl font-bold text-sm uppercase tracking-wider transition"
                >
                    {{ t('auth.login') }}
                </Link>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-20 w-full text-left">
                <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600/15 text-blue-500 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <circle cx="12" cy="12" r="3" />
                            <path d="M12 2v4M12 18v4M2 12h4M18 12h4" />
                        </svg>
                    </div>
                    <h2 class="text-base font-black text-app-text">
                        {{ t('auth.features.matchmaking_title') }}
                    </h2>
                    <p class="text-xs text-app-muted leading-relaxed">
                        {{ t('auth.features.matchmaking_desc') }}
                    </p>
                </div>

                <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-600/15 text-indigo-400 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                        </svg>
                    </div>
                    <h2 class="text-base font-black text-app-text">
                        {{ t('auth.features.chat_title') }}
                    </h2>
                    <p class="text-xs text-app-muted leading-relaxed">
                        {{ t('auth.features.chat_desc') }}
                    </p>
                </div>

                <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm space-y-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-600/15 text-emerald-500 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                    </div>
                    <h2 class="text-base font-black text-app-text">
                        {{ t('auth.features.fair_play_title') }}
                    </h2>
                    <p class="text-xs text-app-muted leading-relaxed">
                        {{ t('auth.features.fair_play_desc') }}
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>
