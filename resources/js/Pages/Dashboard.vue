<script setup>
import { computed } from 'vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ReputationBadge from '@/Components/ReputationBadge.vue';
import { useQueueStore } from '@/Stores/queueStore';
import { useTabStore } from '@/Stores/tabStore';

const { t } = useI18n();
const page = usePage();
const queueStore = useQueueStore();
const tabStore = useTabStore();

defineProps({
    recentReputationEvents: { type: Array, default: () => [] },
    feedbackSummary: {
        type: Object,
        default: () => ({ positive_count: 0, negative_count: 0, total_count: 0, positive_rate: null, top_tags: [] }),
    },
});

const user = computed(() => page.props.auth.user);
const gameAccounts = computed(() => page.props.auth.gameAccounts || []);
const friends = computed(() => page.props.auth.friends || []);
const conversations = computed(() => page.props.auth.conversations || []);
const activeLobby = computed(() => page.props.auth.activeLobby || null);
const activeQueue = computed(() => page.props.auth.activeQueue || null);
const reportBan = computed(() => page.props.auth.reportBan || null);

const repScore = computed(() => user.value?.reputation_score ?? 50);
const repTier = computed(() => user.value?.reputation_tier || 'good');

const repBarColor = computed(() => {
    if (repTier.value === 'trusted') return 'bg-emerald-500';
    if (repTier.value === 'good') return 'bg-blue-500';
    if (repTier.value === 'cautious') return 'bg-amber-500';
    return 'bg-red-500';
});

const formatDateTime = (iso) => {
    if (!iso) return '';
    return new Date(iso).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' });
};

const openChat = (conv) => {
    tabStore.addTab(conv);
    router.visit(route('chat.show', conv.id));
};
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-5xl mx-auto space-y-6">
            <header class="space-y-1.5">
                <h1 class="text-2xl sm:text-3xl font-black text-app-text tracking-tight">
                    {{ t('dashboard.welcome_back', { name: user.name }) }}
                </h1>
                <p class="text-sm text-app-muted">
                    {{ t('dashboard.subtitle') }}
                </p>
            </header>

            <section
                v-if="activeLobby"
                class="p-5 rounded-2xl bg-indigo-600/10 border border-indigo-500/40 flex flex-wrap gap-4 items-center justify-between shadow-sm"
            >
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-indigo-400">
                        {{ t('dashboard.active_lobby_title') }}
                    </p>
                    <p class="text-base font-bold text-app-text mt-1">
                        {{ t('dashboard.active_lobby_desc', { game: activeLobby.game_name }) }}
                    </p>
                </div>
                <button
                    type="button"
                    class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black uppercase tracking-wider transition shadow-sm"
                    @click="openChat(activeLobby)"
                >
                    {{ t('dashboard.open_lobby') }}
                </button>
            </section>

            <section
                v-else-if="activeQueue || queueStore.isInQueue"
                class="p-5 rounded-2xl bg-blue-600/10 border border-blue-500/40 flex flex-wrap gap-4 items-center justify-between shadow-sm"
            >
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-blue-500">
                        {{ t('dashboard.in_queue_title') }}
                    </p>
                    <p class="text-sm font-medium text-app-text mt-1">
                        {{
                            t('dashboard.in_queue_desc', {
                                game: activeQueue?.game_name || '',
                                rank: activeQueue?.rank_name || '',
                            })
                        }}
                    </p>
                </div>
                <span class="font-mono text-xl font-black text-blue-500">
                    {{ queueStore.formatTime(queueStore.timeElapsed) }}
                </span>
            </section>

            <section
                v-if="repTier === 'low_trust'"
                class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/35 text-xs space-y-1.5"
            >
                <p class="font-black uppercase tracking-wider text-[10px] text-amber-500">
                    {{ t('reputation.low_trust_banner_title') }}
                </p>
                <p class="text-app-text leading-relaxed">
                    {{ t('reputation.low_trust_banner_desc') }}
                </p>
                <p class="text-[11px] text-app-muted">
                    {{ t('reputation.low_trust_banner_recovery') }}
                </p>
            </section>

            <section
                v-if="reportBan"
                class="p-4 rounded-2xl bg-red-500/10 border border-red-500/35 flex flex-wrap gap-3 items-center justify-between text-xs text-red-400"
            >
                <div class="space-y-0.5">
                    <p class="font-black uppercase tracking-wider text-[10px] text-red-500">
                        {{ t('reputation.report_ban_active_title') }}
                    </p>
                    <p class="font-medium text-app-text">
                        {{
                            t('reputation.report_ban_notice', {
                                until: formatDateTime(reportBan.until),
                                reason: reportBan.reason || '',
                            })
                        }}
                    </p>
                </div>
            </section>

            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-app-surface p-5 rounded-2xl border border-app-border shadow-sm space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                            {{ t('reputation.label') }}
                        </p>
                        <ReputationBadge :score="repScore" :tier="repTier" size="sm" show-label />
                    </div>
                    <div class="h-2 w-full rounded-full bg-app-bg border border-app-border overflow-hidden">
                        <div
                            :class="['h-full rounded-full transition-all duration-300', repBarColor]"
                            :style="{ width: `${Math.max(0, Math.min(100, repScore))}%` }"
                        />
                    </div>
                    <p class="text-[11px] text-app-muted">
                        {{ t(`reputation.tier_hints.${repTier}`) }}
                    </p>
                </div>
                <div class="bg-app-surface p-5 rounded-2xl border border-app-border shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                        {{ t('dashboard.stats.game_accounts') }}
                    </p>
                    <p class="text-3xl font-black text-blue-500 mt-1.5">{{ gameAccounts.length }}</p>
                </div>
                <div class="bg-app-surface p-5 rounded-2xl border border-app-border shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                        {{ t('dashboard.stats.friends') }}
                    </p>
                    <p class="text-3xl font-black text-emerald-500 mt-1.5">{{ friends.length }}</p>
                </div>
                <div class="bg-app-surface p-5 rounded-2xl border border-app-border shadow-sm">
                    <p class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                        {{ t('dashboard.stats.conversations') }}
                    </p>
                    <p class="text-3xl font-black text-indigo-400 mt-1.5">{{ conversations.length }}</p>
                </div>
            </section>

            <section class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-app-text">{{ t('dashboard.identities_title') }}</h2>
                    <Link
                        :href="route('profile.edit')"
                        class="text-xs font-bold uppercase text-blue-500 hover:underline"
                    >
                        {{ t('dashboard.manage_identities') }}
                    </Link>
                </div>

                <div v-if="gameAccounts.length === 0" class="p-6 rounded-xl bg-app-bg border border-app-border text-center space-y-3">
                    <p class="text-sm text-app-muted">{{ t('dashboard.no_identities') }}</p>
                    <Link
                        :href="route('profile.edit')"
                        class="inline-block px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-black uppercase tracking-wider transition"
                    >
                        {{ t('dashboard.add_identity_cta') }}
                    </Link>
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <div
                        v-for="acc in gameAccounts"
                        :key="acc.id"
                        class="p-4 bg-app-bg rounded-xl border border-app-border"
                    >
                        <p class="text-[10px] text-blue-500 font-black uppercase tracking-wider">
                            {{ acc.game?.name }}
                        </p>
                        <p class="text-base font-bold text-app-text mt-0.5 truncate">{{ acc.in_game_name }}</p>
                        <p class="text-xs text-app-muted mt-0.5">
                            {{ t('common.rank_label') }} {{ acc.rank?.name }}
                        </p>
                    </div>
                </div>
            </section>

            <section v-if="conversations.length > 0" class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm space-y-4">
                <h2 class="text-base font-bold text-app-text">{{ t('dashboard.recent_chats_title') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button
                        v-for="conv in conversations.slice(0, 4)"
                        :key="conv.id"
                        type="button"
                        class="p-4 rounded-xl bg-app-bg border border-app-border hover:border-blue-500/50 text-left flex items-center justify-between transition"
                        @click="openChat(conv)"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-app-text truncate">
                                {{ conv.game_name || t('chat.group_chat') }}
                            </p>
                            <p class="text-[10px] uppercase font-bold text-app-muted mt-0.5">{{ conv.type }}</p>
                        </div>
                        <span
                            v-if="conv.has_unread"
                            class="w-2.5 h-2.5 shrink-0 bg-blue-500 rounded-full animate-pulse"
                        />
                    </button>
                </div>
            </section>
            <section
                v-if="feedbackSummary.total_count > 0"
                class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm space-y-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-app-text">{{ t('feedback.summary_title') }}</h2>
                        <p class="text-[11px] text-app-muted mt-0.5">{{ t('feedback.summary_anonymous_hint') }}</p>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-black">
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 text-emerald-500 font-mono">
                            +{{ feedbackSummary.positive_count }}
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-red-500/15 text-red-500 font-mono">
                            -{{ feedbackSummary.negative_count }}
                        </span>
                        <span
                            v-if="feedbackSummary.positive_rate !== null"
                            class="px-2.5 py-1 rounded-lg bg-blue-500/15 text-blue-500 font-mono"
                        >
                            {{ feedbackSummary.positive_rate }}%
                        </span>
                    </div>
                </div>

                <div v-if="feedbackSummary.top_tags?.length > 0" class="flex flex-wrap gap-2">
                    <span
                        v-for="item in feedbackSummary.top_tags"
                        :key="item.tag"
                        :class="[
                            'px-2.5 py-1 rounded-lg border text-[11px] font-bold inline-flex items-center gap-1.5',
                            item.sentiment === 'positive'
                                ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-500'
                                : 'bg-red-500/10 border-red-500/30 text-red-400',
                        ]"
                    >
                        <span>{{ t(`feedback.tags.${item.tag}`) }}</span>
                        <span class="font-mono text-[10px] opacity-80">×{{ item.count }}</span>
                    </span>
                </div>
            </section>

            <section
                v-if="recentReputationEvents.length > 0"
                class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm space-y-3"
            >
                <h2 class="text-base font-bold text-app-text">{{ t('reputation.recent_activity') }}</h2>
                <div class="divide-y divide-app-border">
                    <div
                        v-for="ev in recentReputationEvents"
                        :key="ev.id"
                        class="py-2.5 flex items-center justify-between gap-3 text-xs"
                    >
                        <div class="min-w-0">
                            <p class="font-bold text-app-text">
                                {{ t(`reputation.events.${ev.type}`) }}
                            </p>
                            <p v-if="ev.reason" class="text-[11px] text-app-muted truncate">
                                {{ ev.reason }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0 text-right">
                            <span
                                :class="[
                                    'font-mono font-black px-2 py-0.5 rounded-md',
                                    ev.delta > 0
                                        ? 'bg-emerald-500/15 text-emerald-500'
                                        : ev.delta < 0
                                          ? 'bg-red-500/15 text-red-500'
                                          : 'bg-app-bg text-app-muted',
                                ]"
                            >
                                {{ ev.delta > 0 ? `+${ev.delta}` : ev.delta }}
                            </span>
                            <span class="font-mono text-[11px] text-app-muted w-9">
                                → {{ ev.score_after }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
