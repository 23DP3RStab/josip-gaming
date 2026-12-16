<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserHistorySummary from '@/Components/Admin/UserHistorySummary.vue';
import UserHistoryTimeline from '@/Components/Admin/UserHistoryTimeline.vue';
import BanUserModal from '@/Components/Modals/BanUserModal.vue';
import ReputationBadge from '@/Components/ReputationBadge.vue';
import InputError from '@/Components/InputError.vue';

const { t } = useI18n();
const page = usePage();

const props = defineProps({
    targetUser: { type: Object, required: true },
    summary: { type: Object, required: true },
    timeline: { type: Array, default: () => [] },
    reputationEvents: { type: Array, default: () => [] },
    feedbackSummary: {
        type: Object,
        default: () => ({ positive_count: 0, negative_count: 0, total_count: 0, positive_rate: null, top_tags: [] }),
    },
    feedbackReceived: { type: Array, default: () => [] },
    feedbackGiven: { type: Array, default: () => [] },
});

const currentUserId = page.props.auth.user.id;
const showBanModal = ref(false);
const showReportBanForm = ref(false);
const feedbackTab = ref('received');

const visibleFeedbackRows = computed(() =>
    feedbackTab.value === 'given' ? props.feedbackGiven : props.feedbackReceived,
);

const repForm = useForm({
    delta: 5,
    reason: '',
});

const reportBanForm = useForm({
    days: 7,
    reason: '',
});

const repPresets = [-20, -10, -5, 5, 10, 20];
const reportBanPresets = [1, 7, 14, 30, 90];

const repBarColor = computed(() => {
    const tier = props.targetUser.reputation_tier;
    if (tier === 'trusted') return 'bg-emerald-500';
    if (tier === 'good') return 'bg-blue-500';
    if (tier === 'cautious') return 'bg-amber-500';
    return 'bg-red-500';
});

const toggleRole = () => {
    router.patch(route('admin.user.role', props.targetUser.id), {}, { preserveScroll: true });
};

const unban = () => {
    router.post(route('admin.user.unban', props.targetUser.id), {}, { preserveScroll: true });
};

const unmute = () => {
    router.post(route('admin.user.unmute', props.targetUser.id), {}, { preserveScroll: true });
};

const liftReportBan = () => {
    router.post(route('admin.user.report-unban', props.targetUser.id), {}, { preserveScroll: true });
};

const submitReputationAdjustment = () => {
    repForm.post(route('admin.user.reputation', props.targetUser.id), {
        preserveScroll: true,
        onSuccess: () => repForm.reset('reason'),
    });
};

const submitReportBan = () => {
    reportBanForm.post(route('admin.user.report-ban', props.targetUser.id), {
        preserveScroll: true,
        onSuccess: () => {
            reportBanForm.reset('reason');
            showReportBanForm.value = false;
        },
    });
};

const formatDateTime = (iso) => {
    if (!iso) return '';
    return new Date(iso).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' });
};
</script>

<template>
    <Head :title="`${targetUser.name} - ${t('admin.history.page_title')}`" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-6xl mx-auto space-y-6 pb-20">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <Link
                    :href="route('admin.dashboard', { tab: 'users' })"
                    class="px-4 py-2 bg-app-surface border border-app-border rounded-lg text-xs font-bold uppercase text-app-text hover:opacity-80 transition"
                >
                    ← {{ t('admin.history.back_to_admin') }}
                </Link>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="targetUser.id !== currentUserId"
                        type="button"
                        class="px-3 py-1.5 rounded-lg border border-app-border bg-app-surface text-xs font-bold uppercase text-app-text hover:border-blue-500 transition"
                        @click="toggleRole"
                    >
                        {{ t('admin.users.role') }}
                    </button>

                    <button
                        v-if="targetUser.is_report_banned"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold uppercase hover:bg-emerald-500 transition"
                        @click="liftReportBan"
                    >
                        {{ t('reputation.lift_report_ban') }}
                    </button>

                    <button
                        v-else-if="targetUser.role !== 'admin' && targetUser.id !== currentUserId"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-rose-600/15 border border-rose-500/40 text-rose-400 hover:bg-rose-600 hover:text-white text-xs font-bold uppercase transition"
                        @click="showReportBanForm = !showReportBanForm"
                    >
                        {{ t('reputation.report_ban_action') }}
                    </button>

                    <button
                        v-if="targetUser.is_muted"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-orange-600 text-white text-xs font-bold uppercase hover:bg-orange-500 transition"
                        @click="unmute"
                    >
                        {{ t('admin.users.unmute') }}
                    </button>

                    <button
                        v-if="!targetUser.is_banned && targetUser.id !== currentUserId"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold uppercase hover:bg-red-500 transition"
                        @click="showBanModal = true"
                    >
                        {{ t('admin.users.ban') }}
                    </button>

                    <button
                        v-else-if="targetUser.is_banned"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold uppercase hover:bg-emerald-500 transition"
                        @click="unban"
                    >
                        {{ t('admin.users.unban') }}
                    </button>
                </div>
            </div>

            <!-- Inline Manual Report-Ban Form -->
            <form
                v-if="showReportBanForm && !targetUser.is_report_banned"
                class="bg-app-surface p-5 rounded-2xl border border-rose-500/40 shadow-sm space-y-3"
                @submit.prevent="submitReportBan"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-xs font-black uppercase tracking-wider text-rose-400">
                        {{ t('reputation.report_ban_form_title', { name: targetUser.name }) }}
                    </h2>
                    <button
                        type="button"
                        class="text-xs text-app-muted hover:text-app-text"
                        @click="showReportBanForm = false"
                    >
                        {{ t('common.cancel') }}
                    </button>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="days in reportBanPresets"
                        :key="days"
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-lg text-[11px] font-bold border transition',
                            reportBanForm.days === days
                                ? 'bg-rose-600 text-white border-rose-600'
                                : 'bg-app-bg text-app-muted border-app-border hover:text-app-text',
                        ]"
                        @click="reportBanForm.days = days"
                    >
                        {{ days }}d
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <input
                            v-model.number="reportBanForm.days"
                            type="number"
                            min="1"
                            max="365"
                            required
                            class="w-full rounded-xl border border-app-border bg-app-bg text-sm text-app-text"
                            :placeholder="t('admin.users.ban_days')"
                        />
                        <InputError :message="reportBanForm.errors.days" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <input
                            v-model="reportBanForm.reason"
                            type="text"
                            required
                            class="w-full rounded-xl border border-app-border bg-app-bg text-sm text-app-text"
                            :placeholder="t('reputation.report_ban_reason_placeholder')"
                        />
                        <InputError :message="reportBanForm.errors.reason" class="mt-1" />
                    </div>
                    <button
                        type="submit"
                        :disabled="reportBanForm.processing"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black uppercase tracking-wider transition disabled:opacity-50"
                    >
                        {{ t('reputation.apply_report_ban') }}
                    </button>
                </div>
            </form>

            <!-- User Profile Header -->
            <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-blue-600 flex items-center justify-center font-black text-xl text-white shadow-lg">
                        {{ targetUser.name.substring(0, 2).toUpperCase() }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-black text-app-text">{{ targetUser.name }}</h1>
                            <ReputationBadge
                                :score="targetUser.reputation_score ?? 50"
                                :tier="targetUser.reputation_tier"
                                size="md"
                                show-label
                            />
                            <span
                                :class="[
                                    'text-[10px] font-black uppercase px-2 py-0.5 rounded-full',
                                    targetUser.role === 'admin'
                                        ? 'bg-blue-500/15 text-blue-500'
                                        : 'bg-app-bg text-app-muted',
                                ]"
                            >
                                {{ targetUser.role }}
                            </span>
                            <span
                                v-if="targetUser.is_banned"
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-red-500/15 text-red-500"
                            >
                                {{
                                    targetUser.is_permanently_banned
                                        ? t('admin.users.perm_banned')
                                        : t('admin.users.banned')
                                }}
                            </span>
                            <span
                                v-else-if="targetUser.is_muted"
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-orange-500/15 text-orange-400"
                            >
                                {{ t('admin.users.muted') }}
                            </span>
                            <span
                                v-else
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-500"
                            >
                                {{ t('admin.users.active') }}
                            </span>
                            <span
                                v-if="targetUser.is_report_banned"
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-400"
                            >
                                {{ t('reputation.report_banned_badge') }}
                            </span>
                        </div>

                        <p class="text-xs text-app-muted mt-1">
                            {{ targetUser.email }} · {{ t('admin.users.joined_col') }}:
                            {{ new Date(targetUser.created_at).toLocaleDateString() }}
                        </p>

                        <p v-if="targetUser.is_banned && targetUser.ban_reason" class="text-xs text-red-400 mt-1">
                            {{ t('admin.users.ban_reason') }}: {{ targetUser.ban_reason }}
                        </p>
                        <p v-else-if="targetUser.is_muted && targetUser.mute_reason" class="text-xs text-orange-400 mt-1">
                            {{ t('admin.users.muted') }}: {{ targetUser.mute_reason }}
                        </p>
                        <p v-if="targetUser.is_report_banned" class="text-xs text-rose-400 mt-1">
                            {{
                                t('reputation.report_ban_notice', {
                                    until: formatDateTime(targetUser.report_banned_until),
                                    reason: targetUser.report_ban_reason || '',
                                })
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <UserHistorySummary :summary="summary" />

            <!-- Reputation Standing, Manual Adjustment & Audit Ledger -->
            <section class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-[220px] flex-1 max-w-md">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-black uppercase tracking-wider text-app-text">
                                {{ t('reputation.admin_section_title') }}
                            </h2>
                            <span class="font-mono text-sm font-black text-app-text">
                                {{ targetUser.reputation_score ?? 50 }} / 100
                            </span>
                        </div>
                        <div class="h-2.5 w-full rounded-full bg-app-bg border border-app-border overflow-hidden">
                            <div
                                :class="['h-full rounded-full transition-all duration-300', repBarColor]"
                                :style="{ width: `${Math.max(0, Math.min(100, targetUser.reputation_score ?? 50))}%` }"
                            />
                        </div>
                    </div>

                    <form
                        v-if="targetUser.id !== currentUserId"
                        class="flex flex-wrap items-end gap-2"
                        @submit.prevent="submitReputationAdjustment"
                    >
                        <div class="space-y-1">
                            <label class="block text-[10px] font-black uppercase text-app-muted">
                                {{ t('reputation.adjust_delta') }}
                            </label>
                            <div class="flex items-center gap-1">
                                <button
                                    v-for="preset in repPresets"
                                    :key="preset"
                                    type="button"
                                    :class="[
                                        'px-2 py-1.5 rounded-lg text-[11px] font-mono font-bold border transition',
                                        repForm.delta === preset
                                            ? 'bg-blue-600 text-white border-blue-600'
                                            : 'bg-app-bg text-app-muted border-app-border hover:text-app-text',
                                    ]"
                                    @click="repForm.delta = preset"
                                >
                                    {{ preset > 0 ? `+${preset}` : preset }}
                                </button>
                                <input
                                    v-model.number="repForm.delta"
                                    type="number"
                                    min="-50"
                                    max="50"
                                    required
                                    class="w-16 rounded-lg border border-app-border bg-app-bg text-xs font-mono text-app-text py-1.5"
                                />
                            </div>
                            <InputError :message="repForm.errors.delta" />
                        </div>

                        <div class="space-y-1">
                            <label class="block text-[10px] font-black uppercase text-app-muted">
                                {{ t('reputation.adjust_reason') }}
                            </label>
                            <input
                                v-model="repForm.reason"
                                type="text"
                                required
                                :placeholder="t('reputation.adjust_reason_placeholder')"
                                class="w-56 rounded-lg border border-app-border bg-app-bg text-xs text-app-text py-1.5"
                            />
                            <InputError :message="repForm.errors.reason" />
                        </div>

                        <button
                            type="submit"
                            :disabled="repForm.processing"
                            class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider transition disabled:opacity-50"
                        >
                            {{ t('reputation.apply_adjustment') }}
                        </button>
                    </form>
                </div>

                <div class="border-t border-app-border pt-4">
                    <p class="text-[10px] font-black uppercase tracking-widest text-app-muted mb-2.5">
                        {{ t('reputation.ledger_title') }} ({{ reputationEvents.length }})
                    </p>
                    <p v-if="reputationEvents.length === 0" class="text-xs text-app-muted italic">
                        {{ t('reputation.ledger_empty') }}
                    </p>
                    <div v-else class="max-h-64 overflow-y-auto custom-scrollbar divide-y divide-app-border">
                        <div
                            v-for="ev in reputationEvents"
                            :key="ev.id"
                            class="py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-app-text">
                                        {{ t(`reputation.events.${ev.type}`) }}
                                    </span>
                                    <Link
                                        v-if="ev.report_id"
                                        :href="route('admin.dashboard', { tab: 'reports', report_id: ev.report_id })"
                                        class="text-[10px] font-mono font-black px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-500 hover:underline"
                                    >
                                        #{{ ev.report_id }}
                                    </Link>
                                    <span v-if="ev.actor" class="text-[11px] text-app-muted">
                                        · {{ ev.actor.name }}
                                    </span>
                                </div>
                                <p v-if="ev.reason" class="text-[11px] text-app-muted">
                                    {{ ev.reason }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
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
                                <span class="font-mono text-[11px] text-app-muted">→ {{ ev.score_after }}</span>
                                <span class="text-[10px] text-app-muted">
                                    {{ formatDateTime(ev.created_at) }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Admin Player Feedback Audit -->
            <section class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-sm font-black uppercase tracking-wider text-app-text">
                            {{ t('feedback.admin_audit_title') }}
                        </h2>
                        <span class="text-[11px] font-mono font-black px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-500">
                            +{{ feedbackSummary.positive_count }}
                        </span>
                        <span class="text-[11px] font-mono font-black px-2 py-0.5 rounded bg-red-500/15 text-red-500">
                            -{{ feedbackSummary.negative_count }}
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            :class="[
                                'px-3 py-1 rounded-lg text-[11px] font-black uppercase transition',
                                feedbackTab === 'received'
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-app-bg text-app-muted border border-app-border hover:text-app-text',
                            ]"
                            @click="feedbackTab = 'received'"
                        >
                            {{ t('feedback.admin_received') }} ({{ feedbackReceived.length }})
                        </button>
                        <button
                            type="button"
                            :class="[
                                'px-3 py-1 rounded-lg text-[11px] font-black uppercase transition',
                                feedbackTab === 'given'
                                    ? 'bg-blue-600 text-white'
                                    : 'bg-app-bg text-app-muted border border-app-border hover:text-app-text',
                            ]"
                            @click="feedbackTab = 'given'"
                        >
                            {{ t('feedback.admin_given') }} ({{ feedbackGiven.length }})
                        </button>
                    </div>
                </div>

                <p v-if="visibleFeedbackRows.length === 0" class="text-xs text-app-muted italic">
                    {{ t('feedback.admin_empty') }}
                </p>

                <div v-else class="max-h-64 overflow-y-auto custom-scrollbar divide-y divide-app-border">
                    <div
                        v-for="fb in visibleFeedbackRows"
                        :key="fb.id"
                        class="py-3 flex flex-wrap items-start justify-between gap-3 text-xs"
                    >
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    :class="[
                                        'font-mono font-black px-2 py-0.5 rounded-md',
                                        fb.rating > 0
                                            ? 'bg-emerald-500/15 text-emerald-500'
                                            : 'bg-red-500/15 text-red-500',
                                    ]"
                                >
                                    {{ fb.weight > 0 ? `+${fb.weight}` : fb.weight }}
                                </span>
                                <span class="text-app-muted">
                                    {{ feedbackTab === 'received' ? t('feedback.from_label') : t('feedback.to_label') }}
                                </span>
                                <Link
                                    v-if="fb.other_user"
                                    :href="route('admin.users.show', fb.other_user.id)"
                                    class="font-bold text-blue-500 hover:underline"
                                >
                                    {{ fb.other_user.name }}
                                </Link>
                                <span v-if="fb.conversation_name" class="text-[11px] text-app-muted">
                                    · {{ fb.conversation_name }}
                                </span>
                            </div>

                            <div v-if="fb.tags?.length > 0" class="flex flex-wrap gap-1">
                                <span
                                    v-for="tag in fb.tags"
                                    :key="tag"
                                    class="px-2 py-0.5 rounded bg-app-bg border border-app-border text-[10px] font-bold text-app-muted"
                                >
                                    {{ t(`feedback.tags.${tag}`) }}
                                </span>
                            </div>

                            <p v-if="fb.comment" class="text-[11px] text-app-muted italic">
                                "{{ fb.comment }}"
                            </p>
                        </div>

                        <span class="text-[10px] text-app-muted shrink-0">
                            {{ formatDateTime(fb.created_at) }}
                        </span>
                    </div>
                </div>
            </section>

            <UserHistoryTimeline :timeline="timeline" />
        </div>

        <BanUserModal :show="showBanModal" :user="targetUser" @close="showBanModal = false" />
    </AuthenticatedLayout>
</template>
