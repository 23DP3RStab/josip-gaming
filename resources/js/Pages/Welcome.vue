<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    canLogin: { type: Boolean, default: true },
    canRegister: { type: Boolean, default: true },
});
</script>

<template>
    <Head title="Welcome" />
    <div class="min-h-screen bg-app-bg text-app-text font-sans selection:bg-blue-500 transition-colors duration-300">
        <nav class="p-6 flex justify-between items-center max-w-7xl mx-auto">
            <div class="flex items-center space-x-2">
                <div class="w-10 h-10 bg-blue-600 rounded-xl flex items-center justify-center font-black text-xl text-white shadow-[0_0_20px_rgba(37,99,235,0.4)]">
                    JG
                </div>
                <span class="text-2xl font-black tracking-tighter uppercase">Josip Gaming</span>
            </div>

            <div v-if="canLogin" class="flex items-center space-x-6">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="text-sm font-bold hover:text-blue-400 transition uppercase"
                >
                    {{ t('auth.dashboard') }}
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="text-sm font-bold hover:text-blue-400 transition uppercase"
                    >
                        {{ t('auth.login') }}
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-black hover:bg-blue-700 transition shadow-lg uppercase"
                    >
                        {{ t('auth.register') }}
                    </Link>
                </template>
            </div>
        </nav>

        <main class="max-w-7xl mx-auto px-6 pt-20 pb-32 flex flex-col items-center text-center">
            <div class="inline-block px-4 py-1 bg-blue-600/10 border border-blue-500/20 rounded-full text-blue-500 text-[10px] font-black uppercase tracking-[0.2em] mb-6">
                {{ t('auth.welcome_badge') }}
            </div>

            <h1 class="text-5xl md:text-8xl font-black tracking-tighter mb-8 bg-gradient-to-b from-app-text to-app-muted bg-clip-text text-transparent leading-none">
                {{ t('auth.welcome_title') }}
            </h1>

            <p class="text-app-muted text-lg md:text-xl max-w-2xl mb-12 font-medium">
                {{ t('auth.welcome_subtitle') }}
            </p>

            <div class="flex flex-col sm:flex-row gap-4">
                <Link
                    :href="$page.props.auth.user ? route('dashboard') : route('register')"
                    class="px-10 py-4 bg-blue-600 text-white rounded-xl font-black text-lg hover:scale-105 transition shadow-[0_0_40px_rgba(37,99,235,0.3)]"
                >
                    {{ t('auth.get_started') }}
                </Link>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mt-32 w-full max-w-4xl border-t border-app-border pt-12">
                <div>
                    <p class="text-3xl font-black">50k+</p>
                    <p class="text-[10px] text-app-muted uppercase font-bold tracking-widest">
                        {{ t('auth.metrics.active_matches') }}
                    </p>
                </div>
                <div>
                    <p class="text-3xl font-black">120</p>
                    <p class="text-[10px] text-app-muted uppercase font-bold tracking-widest">
                        {{ t('auth.metrics.games_supported') }}
                    </p>
                </div>
                <div>
                    <p class="text-3xl font-black">0.5s</p>
                    <p class="text-[10px] text-app-muted uppercase font-bold tracking-widest">
                        {{ t('auth.metrics.chat_latency') }}
                    </p>
                </div>
                <div>
                    <p class="text-3xl font-black">99%</p>
                    <p class="text-[10px] text-app-muted uppercase font-bold tracking-widest">
                        {{ t('auth.metrics.fair_play') }}
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>
