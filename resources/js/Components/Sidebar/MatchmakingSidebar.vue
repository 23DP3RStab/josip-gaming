<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useQueueStore } from '@/Stores/queueStore';

const { t } = useI18n();
const queueStore = useQueueStore();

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
        if (!queueForm.value.game_account_id && accounts.length > 0) {
            queueForm.value.game_account_id = accounts[0].id;
        }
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

const toggleQueue = () => {
    if (props.activeLobby) {
        router.visit(route('chat.show', props.activeLobby.id));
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
            if (!page.props.auth?.activeLobby) {
                queueStore.startQueue();
            }
        },
    });
};
</script>

<template>
    <aside class="w-64 shrink-0 bg-app-sidebar border-r border-app-border flex flex-col p-4 shadow-xl">
        <Link :href="route('dashboard')" class="mb-6 flex items-center space-x-2 hover:opacity-80 transition">
            <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center font-bold text-white shadow-lg">
                JG
            </div>
            <span class="text-xl font-black tracking-tight uppercase text-app-text">Josip Gaming</span>
        </Link>

        <Link
            v-if="user.role === 'admin'"
            :href="route('admin.dashboard')"
            class="w-full mb-4 p-2 block text-center rounded-lg border border-blue-500/30 bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest hover:bg-blue-500 hover:text-white transition"
        >
            {{ t('sidebar.admin') }}
        </Link>

        <div class="flex-1 space-y-5 overflow-y-auto no-scrollbar pr-1">
            <button
                type="button"
                :disabled="!canStartQueue"
                :class="[
                    'w-full py-4 rounded-xl font-black text-xs transition-all shadow-lg uppercase disabled:opacity-50 disabled:cursor-not-allowed',
                    activeLobby
                        ? 'bg-indigo-600 border-2 border-indigo-400 text-white'
                        : queueStore.isInQueue
                          ? 'bg-red-500 animate-pulse text-white'
                          : 'bg-blue-600 hover:bg-blue-700 text-white',
                ]"
                @click="toggleQueue"
            >
                <span v-if="activeLobby">{{ t('sidebar.in_lobby') }}</span>
                <span v-else-if="queueStore.isInQueue">
                    {{ t('sidebar.searching') }} {{ queueStore.formatTime(queueStore.timeElapsed) }}
                </span>
                <span v-else>{{ t('sidebar.matchmaking') }}</span>
            </button>

            <div v-if="!activeLobby" class="space-y-4 p-3 bg-app-bg/50 rounded-lg border border-app-border">
                <p class="text-[10px] text-app-muted uppercase font-bold tracking-widest">
                    {{ t('sidebar.filters') }}
                </p>

                <div v-if="gameAccounts.length === 0" class="text-xs text-app-muted space-y-2">
                    <p>{{ t('sidebar.no_accounts_hint') }}</p>
                    <Link
                        :href="route('profile.edit')"
                        class="inline-block text-blue-500 font-bold hover:underline"
                    >
                        {{ t('dashboard.add_identity_cta') }} →
                    </Link>
                </div>

                <template v-else>
                    <div>
                        <label class="text-[10px] text-app-muted ml-1 uppercase">{{ t('sidebar.account') }}</label>
                        <select
                            v-model="queueForm.game_account_id"
                            :disabled="queueStore.isInQueue"
                            class="w-full bg-app-sidebar border border-app-border rounded text-xs mt-1 text-app-text disabled:opacity-60"
                        >
                            <option value="" disabled>{{ t('sidebar.select_profile') }}</option>
                            <option v-for="acc in gameAccounts" :key="acc.id" :value="acc.id">
                                {{ acc.game?.name }} ({{ acc.rank?.name }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-app-muted ml-1 uppercase">{{ t('sidebar.mood') }}</label>
                        <select
                            v-model="queueForm.mood"
                            :disabled="queueStore.isInQueue"
                            class="w-full bg-app-sidebar border border-app-border rounded text-xs mt-1 text-app-text disabled:opacity-60"
                        >
                            <option value="casual">{{ t('sidebar.casual') }}</option>
                            <option value="competitive">{{ t('sidebar.competitive') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-app-muted ml-1 uppercase">{{ t('sidebar.language') }}</label>
                        <select
                            v-model="queueForm.language"
                            :disabled="queueStore.isInQueue"
                            class="w-full bg-app-sidebar border border-app-border rounded text-xs mt-1 text-app-text disabled:opacity-60"
                        >
                            <option v-for="lang in languages" :key="lang.code" :value="lang.code">
                                {{ lang.name }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-app-muted ml-1 uppercase">{{ t('sidebar.lobby_size') }}</label>
                        <select
                            v-model.number="queueForm.lobby_size"
                            :disabled="queueStore.isInQueue"
                            class="w-full bg-app-sidebar border border-app-border rounded text-xs mt-1 text-app-text disabled:opacity-60"
                        >
                            <option v-for="size in availableLobbySizes" :key="size" :value="size">
                                {{ t(`sidebar.lobby_sizes.${size}`) }}
                            </option>
                        </select>
                    </div>

                    <label class="flex items-center justify-between px-1 cursor-pointer">
                        <span class="text-xs text-app-muted">{{ t('sidebar.mic_required') }}</span>
                        <input
                            v-model="queueForm.mic_required"
                            type="checkbox"
                            :disabled="queueStore.isInQueue"
                            class="rounded bg-app-sidebar border-app-border text-blue-600 focus:ring-0"
                        />
                    </label>
                </template>
            </div>
        </div>
    </aside>
</template>
