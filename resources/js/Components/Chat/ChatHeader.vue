<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useTabStore } from '@/Stores/tabStore';
import { useToast } from '@/Composables/useToast';

const { t } = useI18n();
const page = usePage();
const tabStore = useTabStore();
const { showToast } = useToast();

const props = defineProps({
    conversation: { type: Object, required: true },
    timeLeft: { type: String, required: true },
    hasVotedStay: { type: Boolean, default: false },
});

const emit = defineEmits(['request-leave']);

const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const isReportChat = computed(() => props.conversation.type === 'report');

const isEditingName = ref(false);
const nameForm = useForm({ name: props.conversation.game_name || '' });

watch(
    () => props.conversation.game_name,
    (val) => {
        if (!isEditingName.value) {
            nameForm.name = val || '';
        }
    },
);

const isLowTrust = computed(() => page.props.auth?.user?.reputation_tier === 'low_trust');

const canRename = computed(
    () =>
        !isLowTrust.value &&
        !['private', 'report'].includes(props.conversation.type) &&
        !props.conversation.is_locked,
);

const canLeaveOrDismiss = computed(() => {
    if (!isReportChat.value) return true;
    return Boolean(props.conversation.report?.can_dismiss);
});

const partyStarting = ref(false);

const canQueueFromChat = computed(() => {
    if (!['private', 'group'].includes(props.conversation.type)) return false;
    if (props.conversation.is_locked || props.conversation.is_blocked_private) return false;

    const memberCount = (props.conversation.users || []).length;
    if (memberCount < 2 || memberCount > 4) return false;

    const auth = page.props.auth || {};
    if (auth.activeLobby || auth.activeParty || auth.activeQueue) return false;

    return (auth.gameAccounts || []).some((acc) => (acc.game?.max_party_size ?? 5) >= 3);
});

const queueTogether = () => {
    if (!canQueueFromChat.value || partyStarting.value) return;
    partyStarting.value = true;
    router.post(
        route('party.from-chat', props.conversation.id),
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                const msg = Object.values(errors)[0];
                if (msg) showToast(msg, 'error');
            },
            onFinish: () => {
                partyStarting.value = false;
            },
        },
    );
};

const saveName = () => {
    nameForm.patch(route('chat.update', props.conversation.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditingName.value = false;
            tabStore.updateTabName(props.conversation.id, nameForm.name);
        },
    });
};

const voteStay = () => {
    router.post(route('chat.vote-stay', props.conversation.id), {}, { preserveScroll: true });
};
</script>

<template>
    <div class="bg-app-surface px-4 py-3.5 rounded-2xl border border-app-border flex flex-wrap gap-3 justify-between items-center shadow-sm">
        <div class="flex flex-wrap items-center gap-3 min-w-0">
            <span
                v-if="isReportChat && conversation.report"
                class="text-xs font-mono font-black px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-500 border border-amber-500/30"
            >
                #{{ conversation.report.id }}
            </span>

            <div class="min-w-0">
                <div v-if="!isEditingName" class="flex items-center gap-1.5 group">
                    <h2 class="text-lg font-black tracking-tight text-app-text truncate">
                        {{ conversation.game_name || t('chat.private_chat') }}
                    </h2>
                    <button
                        v-if="canRename"
                        type="button"
                        class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-app-muted opacity-60 group-hover:opacity-100 hover:bg-app-bg hover:text-app-text transition"
                        :title="t('common.edit')"
                        @click="isEditingName = true"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                        </svg>
                    </button>
                </div>

                <form v-else class="flex items-center gap-2" @submit.prevent="saveName">
                    <input
                        v-model="nameForm.name"
                        type="text"
                        required
                        class="bg-app-bg border border-blue-500 rounded-lg text-sm text-app-text px-2.5 py-1 focus:ring-blue-500"
                    />
                    <button
                        type="submit"
                        :disabled="nameForm.processing"
                        class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold uppercase transition"
                    >
                        {{ t('common.save') }}
                    </button>
                    <button
                        type="button"
                        class="px-2.5 py-1 rounded-lg border border-app-border text-app-muted hover:text-app-text text-xs font-bold uppercase transition"
                        @click="isEditingName = false"
                    >
                        {{ t('common.cancel') }}
                    </button>
                </form>

                <p v-if="isReportChat && conversation.report" class="text-[11px] text-app-muted mt-0.5">
                    {{ t('chat.report_about', { name: conversation.report.reported_name || '' }) }}
                    <span v-if="isAdmin && conversation.report.reporter_name">
                        · {{ t('admin.reports.reported_by') }} {{ conversation.report.reporter_name }}
                    </span>
                </p>
            </div>

            <span
                v-if="isReportChat"
                :class="[
                    'text-[10px] px-2.5 py-1 rounded-full border uppercase font-black',
                    conversation.is_closed
                        ? 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30'
                        : 'bg-amber-500/15 text-amber-500 border-amber-500/30',
                ]"
            >
                {{ conversation.is_closed ? t('chat.report_resolved') : t('chat.report_open') }}
            </span>

            <span
                v-else
                :class="[
                    'text-[10px] px-2.5 py-1 rounded-full border uppercase font-mono font-bold',
                    conversation.is_expired
                        ? 'bg-red-500/10 text-red-500 border-red-500/20'
                        : 'bg-amber-500/10 text-amber-500 border-amber-500/20',
                ]"
            >
                {{ timeLeft }}
            </span>
        </div>

        <div class="flex items-center gap-2">
            <Link
                v-if="isReportChat && isAdmin"
                :href="route('admin.dashboard', { tab: 'reports', report_id: conversation.report?.id })"
                class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold uppercase transition"
            >
                {{ t('chat.manage_in_admin') }}
            </Link>

            <button
                v-if="canQueueFromChat"
                type="button"
                :disabled="partyStarting"
                class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold uppercase shadow-sm transition inline-flex items-center gap-1.5 disabled:opacity-50"
                @click="queueTogether"
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                <span>{{ t('party.queue_together') }}</span>
            </button>

            <button
                v-if="conversation.type === 'lobby' && !conversation.is_locked"
                type="button"
                :disabled="hasVotedStay"
                :class="[
                    'px-3.5 py-2 rounded-xl text-xs font-bold uppercase transition',
                    hasVotedStay
                        ? 'bg-app-bg text-app-muted border border-app-border cursor-default'
                        : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm',
                ]"
                @click="voteStay"
            >
                {{ hasVotedStay ? t('chat.voted_stay') : t('chat.vote_stay') }}
            </button>

            <button
                v-if="canLeaveOrDismiss"
                type="button"
                class="px-3.5 py-2 border border-red-500/40 bg-red-500/5 text-red-500 rounded-xl text-xs font-bold hover:bg-red-600 hover:text-white hover:border-red-600 transition uppercase"
                @click="emit('request-leave')"
            >
                {{ isReportChat ? t('chat.dismiss_ticket') : t('chat.leave') }}
            </button>
        </div>
    </div>
</template>
