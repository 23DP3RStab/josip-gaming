<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useQueueStore } from '@/Stores/queueStore';
import { useTabStore } from '@/Stores/tabStore';
import { useToast } from '@/Composables/useToast';
import PartyInvitePicker from '@/Components/Sidebar/PartyInvitePicker.vue';

const { t } = useI18n();
const queueStore = useQueueStore();
const tabStore = useTabStore();
const { showToast } = useToast();

const props = defineProps({
    party: { type: Object, required: true },
    user: { type: Object, required: true },
    gameAccounts: { type: Array, default: () => [] },
    activeQueue: { type: Object, default: null },
});

const languages = [
    { code: 'en', name: 'English' },
    { code: 'lv', name: 'Latviešu' },
    { code: 'ru', name: 'Русский' },
    { code: 'de', name: 'Deutsch' },
];

const isSearching = computed(() => props.party.status === 'searching' || queueStore.isInQueue);
const isLeader = computed(() => Boolean(props.party.is_leader));

const acceptedMembers = computed(() =>
    (props.party.members || []).filter((m) => m.invite_status === 'accepted'),
);
const pendingMembers = computed(() =>
    (props.party.members || []).filter((m) => m.invite_status === 'invited'),
);

// Accounts valid for party matchmaking (games with max_party_size >= 3)
const leaderEligibleAccounts = computed(() =>
    props.gameAccounts.filter((acc) => (acc.game?.max_party_size ?? 5) >= 3),
);

const myAccountsForPartyGame = computed(() =>
    props.gameAccounts.filter((acc) => acc.game_id === props.party.game_id),
);

const canInviteMore = computed(
    () =>
        isLeader.value &&
        !isSearching.value &&
        props.party.accepted_count + props.party.pending_count < props.party.max_members,
);

const actionError = ref('');
const busy = ref(false);

const filterForm = ref({
    game_account_id: props.party.my_member?.game_account_id ?? '',
    mood: props.party.mood,
    language: props.party.language,
    lobby_size: props.party.lobby_size,
    mic_required: Boolean(props.party.mic_required),
    trusted_only: Boolean(props.party.trusted_only),
    strict_rank: Boolean(props.party.strict_rank),
});

watch(
    () => props.party,
    (party) => {
        filterForm.value = {
            game_account_id: party.my_member?.game_account_id ?? leaderEligibleAccounts.value[0]?.id ?? '',
            mood: party.mood,
            language: party.language,
            lobby_size: party.lobby_size,
            mic_required: Boolean(party.mic_required),
            trusted_only: Boolean(party.trusted_only),
            strict_rank: Boolean(party.strict_rank),
        };
    },
    { deep: true },
);

const selectedLeaderAccount = computed(() =>
    leaderEligibleAccounts.value.find((acc) => acc.id === filterForm.value.game_account_id),
);

const availableLobbySizes = computed(() => {
    const maxParty = selectedLeaderAccount.value?.game?.max_party_size ?? props.party.max_party_size ?? 5;
    return [3, 5].filter((size) => size > props.party.accepted_count && size <= maxParty);
});

const saveFilters = () => {
    if (!isLeader.value || isSearching.value || !filterForm.value.game_account_id) return;

    const sizes = availableLobbySizes.value;
    if (sizes.length > 0 && !sizes.includes(filterForm.value.lobby_size)) {
        filterForm.value.lobby_size = sizes[0];
    }

    actionError.value = '';
    router.patch(route('party.filters'), filterForm.value, {
        preserveScroll: true,
        onError: (errors) => {
            actionError.value = Object.values(errors)[0] || '';
        },
    });
};

const changeMemberAccount = (event) => {
    const accountId = Number(event.target.value);
    if (!accountId || isSearching.value) return;
    actionError.value = '';
    router.patch(
        route('party.account'),
        { game_account_id: accountId },
        {
            preserveScroll: true,
            onError: (errors) => {
                actionError.value = Object.values(errors)[0] || '';
            },
        },
    );
};

const kickOrCancelInvite = (userId) => {
    if (busy.value) return;
    busy.value = true;
    actionError.value = '';
    router.delete(route('party.kick', userId), {
        preserveScroll: true,
        onError: (errors) => {
            actionError.value = Object.values(errors)[0] || '';
        },
        onFinish: () => {
            busy.value = false;
        },
    });
};

const toggleReady = () => {
    if (busy.value || isSearching.value) return;
    busy.value = true;
    actionError.value = '';
    router.post(
        route('party.ready'),
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                actionError.value = Object.values(errors)[0] || '';
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
};

const leaveParty = () => {
    if (busy.value) return;
    busy.value = true;
    actionError.value = '';
    router.post(
        route('party.leave'),
        {},
        {
            preserveScroll: true,
            onSuccess: () => queueStore.stopQueue(),
            onFinish: () => {
                busy.value = false;
            },
        },
    );
};

const startSearch = () => {
    if (!props.party.can_start_search || busy.value) return;
    busy.value = true;
    actionError.value = '';

    router.post(
        route('party.start'),
        {},
        {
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
            onError: (errors) => {
                actionError.value = Object.values(errors)[0] || '';
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
};

const cancelSearch = () => {
    if (busy.value) return;
    busy.value = true;
    actionError.value = '';
    router.post(
        route('queue.leave'),
        {},
        {
            preserveScroll: true,
            onSuccess: () => queueStore.stopQueue(),
            onFinish: () => {
                busy.value = false;
            },
        },
    );
};
</script>

<template>
    <div class="p-3.5 rounded-2xl bg-app-surface border border-indigo-500/40 space-y-3.5 shadow-sm">
        <!-- Header -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 min-w-0">
                <span
                    :class="[
                        'w-2 h-2 rounded-full shrink-0',
                        isSearching ? 'bg-blue-500 animate-ping' : 'bg-indigo-500',
                    ]"
                />
                <span class="text-[10px] font-black uppercase tracking-widest text-indigo-400 truncate">
                    {{ isSearching ? t('party.searching_title') : t('party.title') }}
                </span>
                <span class="text-[10px] font-mono font-black text-app-muted">
                    ({{ party.accepted_count }}/{{ party.lobby_size }})
                </span>
            </div>

            <button
                type="button"
                :disabled="busy"
                class="text-[10px] font-bold text-red-400 hover:text-red-300 uppercase transition disabled:opacity-50"
                @click="leaveParty"
            >
                {{ t('party.leave') }}
            </button>
        </div>

        <!-- Searching Timer & Active Badges -->
        <div v-if="isSearching" class="p-2.5 rounded-xl bg-app-bg border border-blue-500/30 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black text-app-text truncate">
                    {{ party.game_name }}
                </span>
                <span class="font-mono text-xs font-black text-blue-400">
                    {{ queueStore.formatTime(queueStore.timeElapsed) }}
                </span>
            </div>

            <p class="text-[11px] text-app-muted">
                {{ party.effective_rank_name || '—' }} · {{ t(`sidebar.lobby_sizes.${party.lobby_size}`) }}
            </p>

            <div class="flex flex-wrap gap-1">
                <span
                    v-if="party.effective_pool === 'trusted_only'"
                    class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-500 text-[9px] font-black uppercase"
                >
                    {{ t('reputation.pool_trusted_only_badge') }}
                </span>
                <span
                    v-else-if="party.effective_pool === 'low'"
                    class="px-1.5 py-0.5 rounded bg-red-500/15 text-red-500 text-[9px] font-black uppercase"
                >
                    {{ t('reputation.pool_low_badge') }}
                </span>
                <span
                    v-if="party.strict_rank"
                    class="px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-400 text-[9px] font-black uppercase"
                >
                    {{ t('party.strict_rank_badge') }}
                </span>
            </div>
        </div>

        <!-- Member Roster -->
        <div class="space-y-1.5">
            <div
                v-for="member in acceptedMembers"
                :key="member.user_id"
                class="px-2.5 py-1.5 rounded-xl bg-app-bg border border-app-border flex items-center justify-between gap-1.5"
            >
                <div class="min-w-0">
                    <div class="flex items-center gap-1">
                        <span
                            v-if="member.is_leader"
                            class="text-[10px] text-amber-400"
                            :title="t('party.leader')"
                        >
                            ★
                        </span>
                        <span class="text-xs font-bold text-app-text truncate">
                            {{ member.name }}
                        </span>
                    </div>
                    <p
                        v-if="member.has_account_for_game"
                        class="text-[10px] text-app-muted truncate"
                    >
                        {{ member.rank_name }}
                    </p>
                    <p v-else class="text-[10px] text-amber-500 font-semibold truncate">
                        {{ t('party.no_profile') }}
                    </p>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <span
                        :class="[
                            'px-1.5 py-0.5 rounded text-[9px] font-black uppercase',
                            member.is_ready
                                ? 'bg-emerald-500/15 text-emerald-500'
                                : 'bg-amber-500/15 text-amber-500',
                        ]"
                    >
                        {{ member.is_ready ? t('party.ready') : t('party.not_ready') }}
                    </span>

                    <button
                        v-if="isLeader && !member.is_leader"
                        type="button"
                        :disabled="busy"
                        class="w-5 h-5 rounded-md flex items-center justify-center text-app-muted hover:text-red-500 hover:bg-red-500/10 transition"
                        :title="t('party.kick')"
                        @click="kickOrCancelInvite(member.user_id)"
                    >
                        ×
                    </button>
                </div>
            </div>

            <!-- Pending Invites -->
            <div
                v-for="invitee in pendingMembers"
                :key="invitee.user_id"
                class="px-2.5 py-1.5 rounded-xl bg-app-bg/50 border border-dashed border-app-border flex items-center justify-between gap-1.5"
            >
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-app-muted truncate block">
                        {{ invitee.name }}
                    </span>
                    <span class="text-[9px] uppercase font-black text-indigo-400">
                        {{ t('party.invited_status') }}
                    </span>
                </div>

                <button
                    v-if="isLeader"
                    type="button"
                    :disabled="busy"
                    class="w-5 h-5 rounded-md flex items-center justify-center text-app-muted hover:text-red-500 hover:bg-red-500/10 transition"
                    :title="t('party.cancel_invite')"
                    @click="kickOrCancelInvite(invitee.user_id)"
                >
                    ×
                </button>
            </div>
        </div>

        <!-- Inline Player Invite Search Drawer (Leader, Forming) -->
        <PartyInvitePicker v-if="canInviteMore" :disabled="busy" />

        <!-- Non-Leader Account Picker / Missing Account Prompt -->
        <div v-if="!isLeader && !isSearching" class="space-y-1.5">
            <div
                v-if="myAccountsForPartyGame.length === 0"
                class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-[11px] text-amber-400 space-y-1"
            >
                <p class="leading-snug">{{ t('party.link_game_account', { game: party.game_name }) }}</p>
                <Link
                    :href="route('profile.edit')"
                    class="inline-flex items-center gap-1 font-bold text-blue-400 hover:underline"
                >
                    <span>{{ t('dashboard.add_identity_cta') }}</span>
                    <span>→</span>
                </Link>
            </div>

            <div v-else>
                <label class="block text-[10px] font-bold text-app-muted uppercase mb-1">
                    {{ t('party.your_profile') }}
                </label>
                <select
                    :value="party.my_member?.game_account_id ?? ''"
                    class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                    @change="changeMemberAccount"
                >
                    <option v-for="acc in myAccountsForPartyGame" :key="acc.id" :value="acc.id">
                        {{ acc.in_game_name }} ({{ acc.rank?.name }})
                    </option>
                </select>
            </div>
        </div>

        <!-- Effective Queue Rank Summary -->
        <div
            v-if="!isSearching && party.effective_rank_name"
            class="px-2.5 py-1.5 rounded-xl bg-app-bg border border-app-border flex items-center justify-between text-[11px]"
        >
            <span class="text-app-muted font-bold">{{ t('party.queue_rank') }}</span>
            <span class="font-black text-app-text">
                {{ party.effective_rank_name }}
                <span v-if="party.is_mixed_rank" class="text-[10px] font-semibold text-indigo-400">
                    ({{ t('party.avg_tag') }})
                </span>
            </span>
        </div>

        <!-- Filters (Editable by Leader, Summary for Members) -->
        <div v-if="!isSearching" class="space-y-2.5 pt-2 border-t border-app-border/70">
            <template v-if="isLeader">
                <div>
                    <label class="block text-[10px] font-bold text-app-muted uppercase mb-1">
                        {{ t('sidebar.account') }}
                    </label>
                    <select
                        v-model.number="filterForm.game_account_id"
                        class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                        @change="saveFilters"
                    >
                        <option v-for="acc in leaderEligibleAccounts" :key="acc.id" :value="acc.id">
                            {{ acc.game?.name }} ({{ acc.rank?.name }})
                        </option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-1.5">
                    <div>
                        <label class="block text-[10px] font-bold text-app-muted uppercase mb-1">
                            {{ t('sidebar.mood') }}
                        </label>
                        <select
                            v-model="filterForm.mood"
                            class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                            @change="saveFilters"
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
                            v-model="filterForm.language"
                            class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                            @change="saveFilters"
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
                        v-model.number="filterForm.lobby_size"
                        class="w-full bg-app-bg border border-app-border rounded-lg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                        @change="saveFilters"
                    >
                        <option v-for="size in availableLobbySizes" :key="size" :value="size">
                            {{ t(`sidebar.lobby_sizes.${size}`) }}
                        </option>
                    </select>
                </div>

                <label class="flex items-center justify-between cursor-pointer select-none">
                    <span class="text-xs font-medium text-app-muted">{{ t('sidebar.mic_required') }}</span>
                    <input
                        v-model="filterForm.mic_required"
                        type="checkbox"
                        class="rounded bg-app-bg border-app-border text-blue-600 focus:ring-blue-500"
                        @change="saveFilters"
                    />
                </label>

                <label
                    :class="[
                        'flex items-center justify-between select-none',
                        party.can_use_strict_rank ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed',
                    ]"
                    :title="party.can_use_strict_rank ? t('party.strict_rank_hint') : t('party.strict_rank_disabled_mixed')"
                >
                    <span class="text-xs font-medium text-app-muted">{{ t('party.strict_rank_toggle') }}</span>
                    <input
                        v-model="filterForm.strict_rank"
                        type="checkbox"
                        :disabled="!party.can_use_strict_rank"
                        class="rounded bg-app-bg border-app-border text-blue-600 focus:ring-blue-500 disabled:opacity-40"
                        @change="saveFilters"
                    />
                </label>

                <div
                    v-if="party.has_low_trust_member"
                    class="p-2 rounded-xl bg-red-500/10 border border-red-500/30 text-[10px] text-red-400 leading-snug"
                >
                    <span class="font-black uppercase text-red-500 block">{{ t('reputation.pool_low_badge') }}</span>
                    {{ t('party.low_trust_pool_notice') }}
                </div>

                <label
                    v-else-if="party.all_trusted_members"
                    class="flex items-center justify-between p-2 rounded-xl bg-emerald-500/10 border border-emerald-500/30 cursor-pointer select-none"
                >
                    <span class="text-[11px] font-bold text-emerald-500">
                        {{ t('reputation.pool_trusted_only_toggle') }}
                    </span>
                    <input
                        v-model="filterForm.trusted_only"
                        type="checkbox"
                        class="rounded bg-app-bg border-emerald-500/50 text-emerald-600 focus:ring-emerald-500"
                        @change="saveFilters"
                    />
                </label>

                <p v-else class="text-[10px] text-app-muted/80 leading-snug">
                    {{ t('party.trusted_requires_all') }}
                </p>
            </template>

            <template v-else>
                <div class="p-2.5 rounded-xl bg-app-bg border border-app-border text-[11px] space-y-1">
                    <p class="font-bold text-app-text truncate">
                        {{ party.game_name }}
                    </p>
                    <p class="text-app-muted">
                        {{ t(`sidebar.${party.mood}`) }} · {{ party.language.toUpperCase() }} · {{ t(`sidebar.lobby_sizes.${party.lobby_size}`) }}
                    </p>
                    <div class="flex flex-wrap gap-1 pt-0.5">
                        <span
                            v-if="party.mic_required"
                            class="px-1.5 py-0.5 rounded bg-app-surface border border-app-border text-[9px] font-bold text-app-muted uppercase"
                        >
                            {{ t('sidebar.mic_required') }}
                        </span>
                        <span
                            v-if="party.strict_rank"
                            class="px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-400 text-[9px] font-black uppercase"
                        >
                            {{ t('party.strict_rank_badge') }}
                        </span>
                        <span
                            v-if="party.effective_pool === 'trusted_only'"
                            class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-500 text-[9px] font-black uppercase"
                        >
                            {{ t('reputation.pool_trusted_only_badge') }}
                        </span>
                        <span
                            v-else-if="party.effective_pool === 'low'"
                            class="px-1.5 py-0.5 rounded bg-red-500/15 text-red-500 text-[9px] font-black uppercase"
                        >
                            {{ t('reputation.pool_low_badge') }}
                        </span>
                    </div>
                </div>
            </template>
        </div>

        <p v-if="actionError" class="text-[11px] text-red-400 leading-snug">
            {{ actionError }}
        </p>

        <!-- Primary CTA -->
        <button
            v-if="isSearching"
            type="button"
            :disabled="busy"
            class="w-full py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-black text-xs uppercase tracking-wider transition shadow-lg shadow-red-600/20 disabled:opacity-50"
            @click="cancelSearch"
        >
            {{ t('sidebar.cancel_search') }}
        </button>

        <template v-else-if="isLeader">
            <button
                type="button"
                :disabled="!party.can_start_search || busy"
                class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-blue-600/20 transition disabled:opacity-50 disabled:cursor-not-allowed"
                @click="startSearch"
            >
                {{ t('sidebar.matchmaking') }}
            </button>

            <p v-if="party.start_block_reason" class="text-[10px] text-amber-400 text-center leading-snug">
                {{ t(`party.block_reasons.${party.start_block_reason}`) }}
            </p>
        </template>

        <button
            v-else
            type="button"
            :disabled="busy || !party.my_member?.has_account_for_game"
            :class="[
                'w-full py-2.5 rounded-xl font-black text-xs uppercase tracking-wider transition disabled:opacity-50 disabled:cursor-not-allowed',
                party.my_member?.is_ready
                    ? 'bg-amber-500/15 border border-amber-500/50 text-amber-500 hover:bg-amber-500/25'
                    : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg shadow-emerald-600/20',
            ]"
            @click="toggleReady"
        >
            {{ party.my_member?.is_ready ? t('party.unready_btn') : t('party.ready_btn') }}
        </button>
    </div>
</template>
