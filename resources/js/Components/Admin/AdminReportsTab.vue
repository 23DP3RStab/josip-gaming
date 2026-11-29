<script setup>
import { nextTick, onMounted, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ResolveReportModal from '@/Components/Modals/ResolveReportModal.vue';
import EvidenceViewer from '@/Components/Admin/EvidenceViewer.vue';
import LiveTranscriptModal from '@/Components/Modals/LiveTranscriptModal.vue';

const { t } = useI18n();

const props = defineProps({
    reports: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
});

const emit = defineEmits(['filter-change']);

const statusFilter = ref(props.filters.report_status || '');
const resolveTarget = ref(null);
const transcriptReportId = ref(null);
const expandedEvidence = reactive({});

watch(statusFilter, (val) => {
    emit('filter-change', { report_status: val, report_id: '' });
});

const scrollToHighlighted = () => {
    if (!props.filters.report_id) return;
    expandedEvidence[props.filters.report_id] = true;
    nextTick(() => {
        const el = document.getElementById(`admin-report-${props.filters.report_id}`);
        el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
};

onMounted(scrollToHighlighted);
watch(() => props.filters.report_id, scrollToHighlighted);

const openReportChat = (conversationId) => {
    if (!conversationId) return;
    router.visit(route('chat.show', conversationId));
};

const hasEvidence = (report) =>
    Boolean(report.evidence_snapshot?.messages?.length || report.has_live_conversation);

const actionBadgeClass = (action) => {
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
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center gap-4">
            <select
                v-model="statusFilter"
                class="bg-app-surface border border-app-border rounded-lg text-xs uppercase font-bold text-app-text"
            >
                <option value="">{{ t('admin.filters.status_all') }}</option>
                <option value="pending">{{ t('admin.filters.status_pending') }}</option>
                <option value="resolved">{{ t('admin.filters.status_resolved') }}</option>
            </select>

            <button
                v-if="filters.report_id"
                type="button"
                class="text-xs font-bold text-blue-500 hover:underline"
                @click="emit('filter-change', { report_id: '' })"
            >
                {{ t('admin.reports.clear_highlight', { id: filters.report_id }) }}
            </button>
        </div>

        <div
            v-for="report in reports"
            :id="`admin-report-${report.id}`"
            :key="report.id"
            :class="[
                'p-5 rounded-xl border space-y-3 transition',
                filters.report_id === report.id
                    ? 'bg-app-surface border-blue-500 ring-2 ring-blue-500/40'
                    : report.status === 'resolved'
                      ? 'bg-app-surface/70 border-app-border opacity-85'
                      : 'bg-app-surface border-red-500/30',
            ]"
        >
            <div class="flex flex-col sm:flex-row justify-between items-start gap-4">
                <div class="space-y-1.5 min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[10px] font-mono font-black px-2 py-0.5 rounded bg-amber-500/15 text-amber-500">
                            #{{ report.id }}
                        </span>
                        <p class="text-xs font-black text-red-500 uppercase tracking-tighter">
                            {{ report.reason }}
                        </p>
                        <span
                            v-if="report.reported_message_id"
                            class="text-[10px] font-bold px-2 py-0.5 rounded bg-red-500/10 text-red-400 border border-red-500/20"
                        >
                            {{ t('admin.evidence.message_report_badge') }}
                        </span>
                        <span
                            v-if="report.resolution_action"
                            :class="[
                                'text-[10px] font-black uppercase px-2 py-0.5 rounded-full',
                                actionBadgeClass(report.resolution_action),
                            ]"
                        >
                            {{ t(`admin.reports.actions.${report.resolution_action}`) }}
                        </span>
                    </div>

                    <p v-if="report.details" class="text-xs text-app-muted whitespace-pre-line">
                        {{ report.details }}
                    </p>

                    <p class="text-app-text text-sm">
                        <b>{{ t('admin.reports.target') }}</b>
                        <Link
                            v-if="report.reported"
                            :href="route('admin.users.show', report.reported.id)"
                            class="ml-1 font-bold text-blue-500 hover:underline"
                        >
                            {{ report.reported.name }}
                        </Link>
                        <span
                            v-if="report.reported?.warnings_count > 0"
                            class="ml-1.5 text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-500"
                        >
                            ⚠ {{ report.reported.warnings_count }}
                        </span>
                    </p>

                    <p class="text-app-muted text-[11px]">
                        {{ t('admin.reports.reported_by') }}
                        <Link
                            v-if="report.reporter"
                            :href="route('admin.users.show', report.reporter.id)"
                            class="font-bold text-blue-500 hover:underline"
                        >
                            {{ report.reporter.name }}
                        </Link>
                        · {{ report.status.toUpperCase() }}
                        <span v-if="report.resolver">
                            · {{ t('admin.reports.resolved_by', { name: report.resolver.name }) }}
                        </span>
                    </p>

                    <div
                        v-if="report.resolution_note"
                        class="mt-2 p-2.5 rounded-lg bg-app-bg border border-app-border text-[11px] text-app-muted"
                    >
                        <span class="font-bold uppercase text-app-text">
                            {{ t('admin.reports.internal_note_label') }}:
                        </span>
                        {{ report.resolution_note }}
                    </div>
                </div>

                <div class="flex flex-wrap shrink-0 items-center gap-2">
                    <button
                        v-if="hasEvidence(report)"
                        type="button"
                        class="bg-app-bg border border-app-border hover:border-amber-500 text-app-text px-3 py-1.5 rounded-lg text-[10px] font-black uppercase transition"
                        @click="expandedEvidence[report.id] = !expandedEvidence[report.id]"
                    >
                        {{
                            expandedEvidence[report.id]
                                ? t('admin.evidence.hide_evidence')
                                : t('admin.evidence.show_evidence')
                        }}
                    </button>

                    <button
                        v-if="report.report_conversation_id"
                        type="button"
                        class="relative bg-app-bg border border-app-border hover:border-blue-500 text-app-text px-3 py-1.5 rounded-lg text-[10px] font-black uppercase transition"
                        @click="openReportChat(report.report_conversation_id)"
                    >
                        {{ t('admin.reports.open_chat') }}
                        <span
                            v-if="report.has_unread_chat"
                            class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-blue-500 rounded-full animate-pulse"
                        />
                    </button>

                    <button
                        v-if="report.status === 'pending'"
                        type="button"
                        class="bg-blue-600 text-white px-3.5 py-1.5 rounded-lg text-[10px] font-black uppercase hover:bg-blue-500 transition"
                        @click="resolveTarget = report"
                    >
                        {{ t('admin.reports.resolve') }}
                    </button>
                </div>
            </div>

            <EvidenceViewer
                v-if="expandedEvidence[report.id]"
                :evidence="report.evidence_snapshot"
                :report-id="report.id"
                :has-live-conversation="Boolean(report.has_live_conversation)"
                @open-live-transcript="transcriptReportId = $event"
            />
        </div>

        <p v-if="reports.length === 0" class="text-center text-app-muted italic py-10">
            {{ t('admin.reports.no_reports') }}
        </p>

        <ResolveReportModal
            :show="Boolean(resolveTarget)"
            :report="resolveTarget"
            @close="resolveTarget = null"
            @open-live-transcript="transcriptReportId = $event"
        />

        <LiveTranscriptModal
            :show="Boolean(transcriptReportId)"
            :report-id="transcriptReportId"
            @close="transcriptReportId = null"
        />
    </div>
</template>
