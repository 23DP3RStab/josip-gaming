<script setup>
import { computed, reactive, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import EvidenceViewer from '@/Components/Admin/EvidenceViewer.vue';
import LiveTranscriptModal from '@/Components/Modals/LiveTranscriptModal.vue';

const { t } = useI18n();

const props = defineProps({
    timeline: { type: Array, default: () => [] },
});

const activeFilter = ref('all');
const expandedEvidence = reactive({});
const transcriptReportId = ref(null);

const counts = computed(() => ({
    all: props.timeline.length,
    penalty: props.timeline.filter((e) => e.category === 'penalty').length,
    reported: props.timeline.filter((e) => e.category === 'reported').length,
    report_issued: props.timeline.filter((e) => e.category === 'report_issued').length,
}));

const filteredTimeline = computed(() => {
    if (activeFilter.value === 'all') return props.timeline;
    return props.timeline.filter((e) => e.category === activeFilter.value);
});

const filterTabs = ['all', 'penalty', 'reported', 'report_issued'];

const toggleEvidence = (key) => {
    expandedEvidence[key] = !expandedEvidence[key];
};

const dotClass = (item) => {
    if (item.category === 'penalty') {
        if (['unban', 'unmute', 'report_unban'].includes(item.action)) return 'bg-emerald-500';
        if (['perm_ban', 'temp_ban'].includes(item.action)) return 'bg-red-500';
        if (item.action === 'report_ban') return 'bg-rose-500';
        if (item.action === 'mute') return 'bg-orange-400';
        return 'bg-amber-500';
    }
    if (item.category === 'reported') return 'bg-red-400';
    return 'bg-blue-500';
};

const categoryBadgeClass = (item) => {
    if (item.category === 'penalty') {
        if (['unban', 'unmute', 'report_unban'].includes(item.action)) return 'bg-emerald-500/15 text-emerald-500';
        if (['perm_ban', 'temp_ban'].includes(item.action)) return 'bg-red-500/15 text-red-500';
        if (item.action === 'report_ban') return 'bg-rose-500/15 text-rose-400';
        if (item.action === 'mute') return 'bg-orange-500/15 text-orange-400';
        return 'bg-amber-500/15 text-amber-500';
    }
    if (item.category === 'reported') return 'bg-red-500/15 text-red-400';
    return 'bg-blue-500/15 text-blue-500';
};

const outcomeBadgeClass = (action) => {
    switch (action) {
        case 'perm_ban':
        case 'temp_ban':
            return 'bg-red-500/15 text-red-500';
        case 'mute':
            return 'bg-orange-500/15 text-orange-400';
        case 'warning':
            return 'bg-amber-500/15 text-amber-500';
        case 'fake_report':
            return 'bg-rose-500/15 text-rose-400';
        default:
            return 'bg-app-bg text-app-muted';
    }
};

const hasEvidence = (item) =>
    Boolean(item.evidence_snapshot?.messages?.length || item.has_live_conversation);
</script>

<template>
    <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-black uppercase tracking-tight text-app-text">
                {{ t('admin.history.timeline_title') }}
            </h2>

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="tab in filterTabs"
                    :key="tab"
                    type="button"
                    :class="[
                        'px-3 py-1.5 rounded-lg text-[11px] font-black uppercase transition',
                        activeFilter === tab
                            ? 'bg-blue-600 text-white'
                            : 'bg-app-bg text-app-muted border border-app-border hover:text-app-text',
                    ]"
                    @click="activeFilter = tab"
                >
                    {{ t(`admin.history.filters.${tab}`) }} ({{ counts[tab] }})
                </button>
            </div>
        </div>

        <p v-if="filteredTimeline.length === 0" class="text-center text-app-muted italic py-10 text-sm">
            {{ t('admin.history.empty_timeline') }}
        </p>

        <div v-else class="relative pl-6 border-l-2 border-app-border space-y-4">
            <div v-for="item in filteredTimeline" :key="item.key" class="relative">
                <span
                    :class="[
                        'absolute -left-[31px] top-4 w-3 h-3 rounded-full ring-4 ring-app-surface',
                        dotClass(item),
                    ]"
                />

                <div class="p-4 rounded-xl bg-app-bg border border-app-border space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                :class="[
                                    'text-[10px] font-black uppercase px-2 py-0.5 rounded-full',
                                    categoryBadgeClass(item),
                                ]"
                            >
                                {{
                                    item.category === 'penalty'
                                        ? t(`admin.history.actions.${item.action}`)
                                        : t(`admin.history.categories.${item.category}`)
                                }}
                            </span>

                            <span
                                v-if="item.duration_hours"
                                class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-app-surface text-app-muted border border-app-border"
                            >
                                {{ item.duration_hours }}h
                            </span>
                            <span
                                v-else-if="item.duration_days"
                                class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-app-surface text-app-muted border border-app-border"
                            >
                                {{ item.duration_days }}d
                            </span>

                            <Link
                                v-if="item.report_id"
                                :href="route('admin.dashboard', { tab: 'reports', report_id: item.report_id })"
                                class="text-[10px] font-mono font-black px-2 py-0.5 rounded bg-amber-500/15 text-amber-500 hover:bg-amber-500/25 transition"
                            >
                                Report #{{ item.report_id }}
                            </Link>

                            <span
                                v-if="item.resolution_action"
                                :class="[
                                    'text-[10px] font-black uppercase px-2 py-0.5 rounded-full',
                                    outcomeBadgeClass(item.resolution_action),
                                ]"
                            >
                                {{ t(`admin.reports.actions.${item.resolution_action}`) }}
                            </span>

                            <span
                                v-else-if="item.status === 'pending'"
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-500"
                            >
                                {{ t('admin.history.summary.pending') }}
                            </span>
                        </div>

                        <span class="text-[11px] text-app-muted font-mono">
                            {{ new Date(item.occurred_at).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' }) }}
                        </span>
                    </div>

                    <!-- Penalty body -->
                    <div v-if="item.category === 'penalty'" class="text-xs space-y-1">
                        <p v-if="item.reason" class="text-app-text font-medium">{{ item.reason }}</p>
                        <p class="text-[11px] text-app-muted">
                            <span v-if="item.admin">
                                {{ t('admin.history.by_admin', { name: item.admin.name }) }}
                            </span>
                            <span v-if="!item.report_id">
                                · {{ t('admin.history.direct_action') }}
                            </span>
                        </p>
                    </div>

                    <!-- Report body (reported or report_issued) -->
                    <div v-else class="text-xs space-y-1.5">
                        <p class="font-bold text-app-text">{{ item.reason }}</p>
                        <p v-if="item.details" class="text-app-muted whitespace-pre-line">
                            {{ item.details }}
                        </p>

                        <p class="text-[11px] text-app-muted">
                            <template v-if="item.category === 'reported' && item.other_user">
                                {{ t('admin.reports.reported_by') }}
                                <Link
                                    :href="route('admin.users.show', item.other_user.id)"
                                    class="text-blue-500 hover:underline font-bold"
                                >
                                    {{ item.other_user.name }}
                                </Link>
                            </template>
                            <template v-else-if="item.category === 'report_issued' && item.other_user">
                                {{ t('admin.reports.target') }}
                                <Link
                                    :href="route('admin.users.show', item.other_user.id)"
                                    class="text-blue-500 hover:underline font-bold"
                                >
                                    {{ item.other_user.name }}
                                </Link>
                            </template>
                            <span v-if="item.resolver">
                                · {{ t('admin.reports.resolved_by', { name: item.resolver.name }) }}
                            </span>
                        </p>

                        <div
                            v-if="item.resolution_note"
                            class="p-2 rounded-lg bg-app-surface border border-app-border text-[11px] text-app-muted"
                        >
                            <span class="font-bold uppercase text-app-text">
                                {{ t('admin.reports.internal_note_label') }}:
                            </span>
                            {{ item.resolution_note }}
                        </div>
                    </div>

                    <!-- Links & expandable evidence -->
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <Link
                            v-if="item.report_conversation_id"
                            :href="route('chat.show', item.report_conversation_id)"
                            class="text-[10px] font-black uppercase text-blue-500 hover:underline"
                        >
                            {{ t('admin.reports.open_chat') }} →
                        </Link>

                        <button
                            v-if="item.report_id && hasEvidence(item)"
                            type="button"
                            class="text-[10px] font-black uppercase text-app-muted hover:text-app-text underline"
                            @click="toggleEvidence(item.key)"
                        >
                            {{
                                expandedEvidence[item.key]
                                    ? t('admin.evidence.hide_evidence')
                                    : t('admin.evidence.show_evidence')
                            }}
                        </button>
                    </div>

                    <EvidenceViewer
                        v-if="expandedEvidence[item.key] && item.report_id"
                        :evidence="item.evidence_snapshot"
                        :report-id="item.report_id"
                        :has-live-conversation="Boolean(item.has_live_conversation)"
                        @open-live-transcript="transcriptReportId = $event"
                    />
                </div>
            </div>
        </div>

        <LiveTranscriptModal
            :show="Boolean(transcriptReportId)"
            :report-id="transcriptReportId"
            @close="transcriptReportId = null"
        />
    </div>
</template>
