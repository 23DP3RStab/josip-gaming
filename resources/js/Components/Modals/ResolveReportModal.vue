<script setup>
import { computed, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import EvidenceViewer from '@/Components/Admin/EvidenceViewer.vue';
import ReputationBadge from '@/Components/ReputationBadge.vue';

const { t } = useI18n();

const props = defineProps({
    show: { type: Boolean, default: false },
    report: { type: Object, default: null },
});

const emit = defineEmits(['close', 'open-live-transcript']);

const form = useForm({
    action: 'dismissed',
    duration_hours: 24,
    duration_days: 7,
    report_ban_days: null,
    punishment_reason: '',
    reporter_message: '',
    resolution_note: '',
});

const mutePresets = [1, 6, 24, 72, 168];
const banPresets = [1, 3, 7, 14, 30];
const reportBanPresets = [1, 7, 14, 30, 90];

const targetIsAdmin = computed(() => props.report?.reported?.role === 'admin');
const reporterIsAdmin = computed(() => props.report?.reporter?.role === 'admin');
const isPunishment = computed(() => !['dismissed', 'fake_report'].includes(form.action));
const isSevere = computed(() => ['temp_ban', 'perm_ban'].includes(form.action));

const actions = [
    { key: 'dismissed', color: 'border-app-border text-app-text' },
    { key: 'fake_report', color: 'border-rose-500/40 text-rose-400' },
    { key: 'warning', color: 'border-amber-500/40 text-amber-500' },
    { key: 'mute', color: 'border-orange-500/40 text-orange-400' },
    { key: 'temp_ban', color: 'border-red-500/40 text-red-400' },
    { key: 'perm_ban', color: 'border-red-600 text-red-500' },
];

watch(
    () => props.show,
    (open) => {
        if (open && props.report) {
            form.reset();
            form.clearErrors();
            form.action = 'dismissed';
            form.duration_hours = 24;
            form.duration_days = 7;
            form.report_ban_days = null;
            form.punishment_reason = props.report.reason || '';
        }
    },
);

const submit = () => {
    if (!props.report) return;
    form.patch(route('admin.reports.resolve', props.report.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Modal :show="show" max-width="xl" @close="emit('close')">
        <form
            v-if="report"
            class="bg-app-surface p-6 text-app-text space-y-5 max-h-[85vh] overflow-y-auto custom-scrollbar"
            @submit.prevent="submit"
        >
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-mono font-black px-2 py-0.5 rounded bg-amber-500/15 text-amber-500">
                            #{{ report.id }}
                        </span>
                        <h2 class="text-lg font-black uppercase tracking-tight text-app-text">
                            {{ t('admin.reports.resolve_modal_title') }}
                        </h2>
                    </div>
                    <p class="text-xs text-app-muted mt-1 flex flex-wrap items-center gap-1.5">
                        <span>{{ t('admin.reports.target') }}</span>
                        <Link
                            v-if="report.reported"
                            :href="route('admin.users.show', report.reported.id)"
                            class="font-bold text-blue-500 hover:underline"
                        >
                            {{ report.reported.name }}
                        </Link>
                        <ReputationBadge
                            v-if="report.reported"
                            :score="report.reported.reputation_score ?? 50"
                            :tier="report.reported.reputation_tier"
                            size="xs"
                        />
                        <span>· {{ t('admin.reports.reported_by') }}</span>
                        <Link
                            v-if="report.reporter"
                            :href="route('admin.users.show', report.reporter.id)"
                            class="font-bold text-blue-500 hover:underline"
                        >
                            {{ report.reporter.name }}
                        </Link>
                        <ReputationBadge
                            v-if="report.reporter"
                            :score="report.reporter.reputation_score ?? 50"
                            :tier="report.reporter.reputation_tier"
                            size="xs"
                        />
                    </p>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-app-bg border border-app-border space-y-2 text-xs">
                <p class="font-bold text-red-400 uppercase">{{ report.reason }}</p>
                <p v-if="report.details" class="text-app-muted whitespace-pre-line">{{ report.details }}</p>

                <div
                    v-if="report.reported"
                    class="pt-2 mt-2 border-t border-app-border flex flex-wrap gap-3 text-[11px] text-app-muted"
                >
                    <span>
                        {{ t('admin.reports.history_reports', { count: report.reported.reports_received_count ?? 0 }) }}
                    </span>
                    <span>
                        {{ t('admin.reports.history_warnings', { count: report.reported.warnings_count ?? 0 }) }}
                    </span>
                    <span v-if="report.reported.is_muted" class="text-amber-500 font-bold uppercase">
                        {{ t('admin.users.muted') }}
                    </span>
                    <span v-if="report.reported.is_banned" class="text-red-500 font-bold uppercase">
                        {{
                            report.reported.is_permanently_banned
                                ? t('admin.users.perm_banned')
                                : t('admin.users.banned')
                        }}
                    </span>
                </div>
            </div>

            <EvidenceViewer
                v-if="report.evidence_snapshot || report.has_live_conversation"
                :evidence="report.evidence_snapshot"
                :report-id="report.id"
                :has-live-conversation="Boolean(report.has_live_conversation)"
                @open-live-transcript="emit('open-live-transcript', $event)"
            />

            <div class="space-y-2">
                <label class="block text-[10px] font-black uppercase tracking-widest text-app-muted">
                    {{ t('admin.reports.select_action') }}
                </label>

                <p v-if="targetIsAdmin" class="text-xs text-amber-500">
                    {{ t('admin.reports.admin_target_notice') }}
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <button
                        v-for="item in actions"
                        :key="item.key"
                        type="button"
                        :disabled="targetIsAdmin && !['dismissed', 'fake_report'].includes(item.key)"
                        :class="[
                            'p-3 rounded-xl border text-left transition disabled:opacity-40 disabled:cursor-not-allowed',
                            form.action === item.key
                                ? 'bg-blue-600/15 border-blue-500 ring-1 ring-blue-500'
                                : `bg-app-bg hover:bg-app-sidebar ${item.color}`,
                        ]"
                        @click="form.action = item.key"
                    >
                        <p class="text-xs font-black uppercase">
                            {{ t(`admin.reports.actions.${item.key}`) }}
                        </p>
                        <p class="text-[11px] text-app-muted mt-0.5">
                            {{ t(`admin.reports.action_descs.${item.key}`) }}
                        </p>
                    </button>
                </div>
                <InputError :message="form.errors.action" />
            </div>

            <div
                v-if="form.action === 'fake_report' && !reporterIsAdmin"
                class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 space-y-2"
            >
                <label class="block text-[10px] font-black uppercase text-rose-400">
                    {{ t('reputation.report_ban_optional_label') }}
                </label>
                <p class="text-[11px] text-app-muted">
                    {{ t('reputation.report_ban_optional_hint') }}
                </p>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-lg text-[11px] font-bold border transition',
                            form.report_ban_days === null || form.report_ban_days === ''
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-app-bg text-app-muted border-app-border hover:text-app-text',
                        ]"
                        @click="form.report_ban_days = null"
                    >
                        {{ t('reputation.report_ban_auto') }}
                    </button>
                    <button
                        v-for="days in reportBanPresets"
                        :key="days"
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-lg text-[11px] font-bold border transition',
                            form.report_ban_days === days
                                ? 'bg-rose-600 text-white border-rose-600'
                                : 'bg-app-bg text-app-muted border-app-border hover:text-app-text',
                        ]"
                        @click="form.report_ban_days = days"
                    >
                        {{ days }}d
                    </button>
                </div>
                <InputError :message="form.errors.report_ban_days" />
            </div>

            <div v-if="form.action === 'mute'" class="space-y-2">
                <label class="block text-[10px] font-black uppercase text-app-muted">
                    {{ t('admin.reports.mute_duration_hours') }}
                </label>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="hrs in mutePresets"
                        :key="hrs"
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-lg text-[11px] font-bold border transition',
                            form.duration_hours === hrs
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-app-bg text-app-muted border-app-border hover:text-app-text',
                        ]"
                        @click="form.duration_hours = hrs"
                    >
                        {{ hrs >= 24 ? `${hrs / 24}d` : `${hrs}h` }}
                    </button>
                </div>
                <input
                    v-model.number="form.duration_hours"
                    type="number"
                    min="1"
                    max="720"
                    required
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.duration_hours" />
            </div>

            <div v-if="form.action === 'temp_ban'" class="space-y-2">
                <label class="block text-[10px] font-black uppercase text-app-muted">
                    {{ t('admin.users.ban_days') }}
                </label>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="days in banPresets"
                        :key="days"
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-lg text-[11px] font-bold border transition',
                            form.duration_days === days
                                ? 'bg-blue-600 text-white border-blue-600'
                                : 'bg-app-bg text-app-muted border-app-border hover:text-app-text',
                        ]"
                        @click="form.duration_days = days"
                    >
                        {{ days }}d
                    </button>
                </div>
                <input
                    v-model.number="form.duration_days"
                    type="number"
                    min="1"
                    max="3650"
                    required
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.duration_days" />
            </div>

            <div v-if="isPunishment">
                <label class="block text-[10px] font-black uppercase text-app-muted mb-1">
                    {{ t('admin.reports.punishment_reason') }}
                </label>
                <input
                    v-model="form.punishment_reason"
                    type="text"
                    required
                    :placeholder="t('admin.reports.punishment_reason_placeholder')"
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.punishment_reason" class="mt-1" />
            </div>

            <div>
                <label class="block text-[10px] font-black uppercase text-app-muted mb-1">
                    {{ t('admin.reports.reporter_message') }}
                </label>
                <textarea
                    v-model="form.reporter_message"
                    rows="2"
                    :placeholder="t('admin.reports.reporter_message_placeholder')"
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.reporter_message" class="mt-1" />
            </div>

            <div>
                <label class="block text-[10px] font-black uppercase text-app-muted mb-1">
                    {{ t('admin.reports.internal_note') }}
                </label>
                <textarea
                    v-model="form.resolution_note"
                    rows="2"
                    :placeholder="t('admin.reports.internal_note_placeholder')"
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.resolution_note" class="mt-1" />
            </div>

            <div class="flex justify-end gap-3 pt-2 border-t border-app-border">
                <SecondaryButton type="button" @click="emit('close')">
                    {{ t('common.cancel') }}
                </SecondaryButton>
                <DangerButton v-if="isSevere" type="submit" :disabled="form.processing">
                    {{ t('admin.reports.confirm_resolve') }}
                </DangerButton>
                <PrimaryButton v-else type="submit" :disabled="form.processing">
                    {{ t('admin.reports.confirm_resolve') }}
                </PrimaryButton>
            </div>
        </form>
    </Modal>
</template>
