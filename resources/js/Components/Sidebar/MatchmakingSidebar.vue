<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useQueueStore } from '@/Stores/queueStore';
import { useTabStore } from '@/Stores/tabStore';
import { useToast } from '@/Composables/useToast';

const { t } = useI18n();
const queueStore = useQueueStore();
const tabStore = useTabStore();
const { showToast } = useToast();

const props = defineProps({
    user: { type: Object, required: true },
    gameAccounts: { type: Array, default: () => [] },
    activeLobby: { type: Object, default: null },
    activeQueue: { type: Object, default: null },
});

const languages = [
    { code: 'en', name: 'English' },
    { code: 'lv', name: 'Latviešu' },
    { code: 'ru', name: 'Русский' },
    { code: 'de', name: 'Deutsch' },
];

const allLobbySizes = [2, 3, 5];

const queueForm = ref({
    game_account_id: props.activeQueue?.game_account_id ?? props.gameAccounts[0]?.id ?? '',
    mood: props.activeQueue?.mood ?? 'casual',
    mic_required: props.activeQueue?.mic_required ?? false,
    language: props.activeQueue?.language ?? 'en',
    lobby_size: props.activeQueue?.lobby_size ?? 2,
});

watch(
    () => props.gameAccounts,
    (accounts) => {
        const hasSelected = accounts.some((acc) => acc.id === queueForm.value.game_account_id);
        if (!hasSelected) {
            queueForm.value.game_account_id = accounts[0]?.id ?? '';
        }
    },
    { immediate: true },
);

watch(
    () => props.activeQueue,
    (queue) => {
        if (!queue) return;
        queueForm.value.game_account_id = queue.game_account_id;
        queueForm.value.mood = queue.mood;
        queueForm.value.mic_required = Boolean(queue.mic_required);
        queueForm.value.language = queue.language;
        queueForm.value.lobby_size = queue.lobby_size;
    },
    { immediate: true },
);

const selectedAccount = computed(() =>
    props.gameAccounts.find((acc) => acc.id === queueForm.value.game_account_id),
);

const availableLobbySizes = computed(() => {
    const maxParty = selectedAccount.value?.game?.max_party_size ?? 5;
    return allLobbySizes.filter((size) => size <= maxParty);
});

watch(availableLobbySizes, (sizes) => {
    if (sizes.length > 0 && !sizes.includes(queueForm.value.lobby_size)) {
        queueForm.value.lobby_size = sizes[0];
    }
});

const canStartQueue = computed(
    () => Boolean(props.activeLobby) || queueStore.isInQueue || Boolean(queueForm.value.game_account_id),
);

const openActiveLobby = () => {
    if (!props.activeLobby) return;
    tabStore.addTab(props.activeLobby);
    router.visit(route('chat.show', props.activeLobby.id));
};

const toggleQueue = () => {
    if (props.activeLobby) {
        openActiveLobby();
        return;
    }

    if (queueStore.isInQueue) {
        router.post(
            route('queue.leave'),
            {},
            {
                preserveScroll: true,
                onSuccess: () => queueStore.stopQueue(),
            },
        );
        return;
    }

    if (!queueForm.value.game_account_id) return;

    router.post(route('queue.join'), queueForm.value, {
        preserveScroll: true,
        onSuccess: (page) => {
            const matchedLobby = page.props.conversation?.type === 'lobby'
                ? page.props.conversation
                : page.props.auth?.activeLobby;

            if (matchedLobby) {
                tabStore.addTab(matchedLobby);
                showToast(
                    t('sidebar.match_found_toast', { game: matchedLobby.game_name || 'Lobby' }),
                    'info',
                );
            } else {
                queueStore.startQueue();
            }
        },
    });
};
</script>

<template>
    <aside class="w-64 shrink-0 bg-app-sidebar border-r border-app-border flex flex-col p-4">
        <Link :href="route('dashboard')" class="mb-5 flex items-center gap-2.5 group">
            <div class="w-9 h-9 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center font-black text-sm text-white shadow-lg shadow-blue-600/20 group-hover:scale-105 transition">
                JG
            </div>
            <div class="leading-tight">
                <span class="block text-sm font-black tracking-tight uppercase text-app-text">
                    Josip Gaming
                </span>
                <span class="block text-[10px] font-semibold text-app-muted">
                    Squad Matchmaking
                </span>
            </div>
        </Link>

        <nav class="space-y-1 mb-5">
            <Link
                :href="route('dashboard')"
                :class="[
                    'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold transition',
                    route().current('dashboard')
                        ? 'bg-blue-600/15 text-blue-500 border border-blue-500/25'
                        : 'text-app-muted hover:text-app-text hover:bg-app-surface border border-transparent',
                ]"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="9" rx="1" />
                    <rect x="14" y="3" width="7" height="5" rx="1" />
                    <rect x="14" y="12" width="7" height="9" rx="1" />
                    <rect x="3" y="16" width="7" height="5" rx="1" />
                </svg>
                <span>{{ t('dashboard.title') }}</span>
            </Link>

            <Link
                :href="route('profile.edit')"
                :class="[
                    'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold transition',
                    route().current('profile.edit')
                        ? 'bg-blue-600/15 text-blue-500 border border-blue-500/25'
                        : 'text-app-muted hover:text-app-text hover:bg-app-surface border border-transparent',
                ]"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3" />
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" />
                </svg>
                <span>{{ t('settings.title') }}</span>
            </Link>

            <Link
                v-if="user.role === 'admin'"
                :href="route('admin.dashboard')"
                :class="[
                    'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold transition',
                    route().current('admin.*')
                        ? 'bg-blue-600/15 text-blue-500 border border-blue-500/25'
                        : 'text-app-muted hover:text-app-text hover:bg-app-surface border border-transparent',
                ]"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                </svg>
                <span>{{ t('sidebar.admin') }}</span>
            </Link>
        </nav>

        <div class="flex-1 space-y-4 overflow-y-auto no-scrollbar">
            <!-- Active Lobby Banner -->
            <div
                v-if="activeLobby"
                class="p-4 rounded-2xl bg-indigo-600/10 border border-indigo-500/40 space-y-3"
            >
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse" />
                    <span class="text-[10px] font-black uppercase tracking-widest text-indigo-400">
                        {{ t('sidebar.active_match') }}
                    </span>
                </div>
                <p class="text-sm font-black text-app-text truncate">
                    {{ activeLobby.game_name }}
                </p>
                <button
                    type="button"
                    class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-indigo-600/20 transition"
                    @click="openActiveLobby"
                >
                    {{ t('sidebar.in_lobby') }}
                </button>
            </div>

            <!-- Searching Queue Panel -->
            <div
                v-else-if="queueStore.isInQueue"
                class="p-4 rounded-2xl bg-app-surface border border-blue-500/40 space-y-3 shadow-sm"
            >
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-blue-500">
                        <span class="w-2 h-2 rounded-full bg-blue-500 animate-ping" />
                        {{ t('sidebar.searching') }}
                    </span>
                    <span class="font-mono text-sm font-black text-app-text">
                        {{ queueStore.formatTime(queueStore.timeElapsed) }}
                    </span>
                </div>

                <div v-if="selectedAccount || activeQueue" class="p-2.5 rounded-xl bg-app-bg border border-app-border text-xs space-y-0.5">
                    <p class="font-bold text-app-text truncate">
                        {{ activeQueue?.game_name || selectedAccount?.game?.name }}
                    </p>
                    <p class="text-[11px] text-app-muted">
                        {{ activeQueue?.rank_name || selectedAccount?.rank?.name }} ·
                        {{ t(`sidebar.lobby_sizes.${queueForm.lobby_size}`) }}
                    </p>
                </div>

                <button
                    type="button"
                    class="w-full py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-xs uppercase tracking-wider transition shadow-lg shadow-red-600/20"
                    @click="toggleQueue"
                >
                    {{ t('sidebar.cancel_search') }}
                </button>
            </div>

            <!-- Matchmaking Setup Card -->
            <div v-else class="p-4 rounded-2xl bg-app-surface border border-app-border space-y-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-[10px] text-app-muted uppercase font-black tracking-widest">
                        {{ t('sidebar.filters') }}
                    </p>
                </div>

                <div v-if="gameAccounts.length === 0" class="text-xs text-app-muted space-y-2.5">
                    <p class="leading-relaxed">{{ t('sidebar.no_accounts_hint') }}</p>
                    <Link
                        :href="route('profile.edit')"
                        class="inline-flex items-center gap-1 text-blue-500 font-bold hover:underline"
                    >
                        <span>{{ t('dashboard.add_identity_cta') }}</span>
                        <span>→</span>
                    </Link>
                </div>

                <template v-else>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-[10px] font-bold text-app-muted uppercase mb-1">
                                {{ t('sidebar.account') }}
                            </label>
                            <select
                                v-model="queueForm.game_account_id"
                                class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="" disabled>{{ t('sidebar.select_profile') }}</option>
                                <option v-for="acc in gameAccounts" :key="acc.id" :value="acc.id">
                                    {{ acc.game?.name }} ({{ acc.rank?.name }})
                                </option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold text-app-muted uppercase mb-1">
                                    {{ t('sidebar.mood') }}
                                </label>
                                <select
                                    v-model="queueForm.mood"
                                    class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option value="casual">{{ t('sidebar.casual') }}</option>
                                    <option value="competitive">{{ t('sidebar.competitive') }}</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-app-muted uppercase mb-1">
                                    {{ t('sidebar.language') }}
                                </label>
                                <select
                                    v-model="queueForm.language"
                                    class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option v-for="lang in languages" :key="lang.code" :value="lang.code">
                                        {{ lang.name }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-app-muted uppercase mb-1">
                                {{ t('sidebar.lobby_size') }}
                            </label>
                            <select
                                v-model.number="queueForm.lobby_size"
                                class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option v-for="size in availableLobbySizes" :key="size" :value="size">
                                    {{ t(`sidebar.lobby_sizes.${size}`) }}
                                </option>
                            </select>
                        </div>

                        <label class="flex items-center justify-between pt-1 cursor-pointer select-none">
                            <span class="text-xs font-medium text-app-muted">{{ t('sidebar.mic_required') }}</span>
                            <input
                                v-model="queueForm.mic_required"
                                type="checkbox"
                                class="rounded bg-app-bg border-app-border text-blue-600 focus:ring-blue-500"
                            />
                        </label>
                    </div>

                    <button
                        type="button"
                        :disabled="!canStartQueue"
                        class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-blue-600/20 transition disabled:opacity-50 disabled:cursor-not-allowed"
                        @click="toggleQueue"
                    >
                        {{ t('sidebar.matchmaking') }}
                    </button>
                </template>
            </div>
        </div>
    </aside>
</template>
