<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useTabStore } from '@/Stores/tabStore';

const { t } = useI18n();
const page = usePage();
const tabStore = useTabStore();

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

const canRename = computed(
    () =>
        !['private', 'report'].includes(props.conversation.type) &&
        !props.conversation.is_locked,
);

const canLeaveOrDismiss = computed(() => {
    if (!isReportChat.value) return true;
    return Boolean(props.conversation.report?.can_dismiss);
});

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
    <div class="bg-app-sidebar p-4 mb-4 rounded-xl border border-app-border flex flex-wrap gap-3 justify-between items-center shadow-lg">
        <div class="flex flex-wrap items-center gap-3">
            <span
                v-if="isReportChat && conversation.report"
                class="text-xs font-mono font-black px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-500 border border-amber-500/30"
            >
                #{{ conversation.report.id }}
            </span>

            <div>
                <div v-if="!isEditingName" class="flex items-center group">
                    <h2 class="text-xl font-bold text-app-text">
                        {{ conversation.game_name || t('chat.private_chat') }}
                    </h2>
                    <button
                        v-if="canRename"
                        type="button"
                        class="ml-2 text-app-muted hover:text-app-text opacity-0 group-hover:opacity-100 transition"
                        @click="isEditingName = true"
                    >
                        ✎
                    </button>
                </div>

                <form v-else class="flex items-center gap-2" @submit.prevent="saveName">
                    <input
                        v-model="nameForm.name"
                        type="text"
                        required
                        class="bg-app-bg border border-blue-500 rounded text-sm text-app-text px-2 py-1"
                    />
                    <button type="submit" :disabled="nameForm.processing" class="text-green-500 text-xs font-bold uppercase">
                        {{ t('common.save') }}
                    </button>
                    <button type="button" class="text-app-muted text-xs font-bold uppercase" @click="isEditingName = false">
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
                    'text-[10px] px-2.5 py-1 rounded border uppercase font-black',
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
                    'text-[10px] px-2 py-1 rounded border uppercase font-mono',
                    conversation.is_expired
                        ? 'bg-red-500/10 text-red-500 border-red-500/20'
                        : 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20',
                ]"
            >
                {{ timeLeft }}
            </span>
        </div>

        <div class="flex items-center space-x-3">
            <Link
                v-if="isReportChat && isAdmin"
                :href="route('admin.dashboard', { tab: 'reports' })"
                class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold uppercase transition"
            >
                {{ t('chat.manage_in_admin') }}
            </Link>

            <button
                v-if="conversation.type === 'lobby' && !conversation.is_locked"
                type="button"
                :disabled="hasVotedStay"
                :class="[
                    'px-4 py-2 rounded-lg text-xs font-bold uppercase transition',
                    hasVotedStay
                        ? 'bg-app-bg text-app-muted cursor-default'
                        : 'bg-green-600 hover:bg-green-700 text-white',
                ]"
                @click="voteStay"
            >
                {{ hasVotedStay ? t('chat.voted_stay') : t('chat.vote_stay') }}
            </button>

            <button
                v-if="canLeaveOrDismiss"
                type="button"
                class="px-4 py-2 border border-red-500/50 text-red-500 rounded-lg text-xs font-bold hover:bg-red-600 hover:text-white transition uppercase"
                @click="emit('request-leave')"
            >
                {{ isReportChat ? t('chat.dismiss_ticket') : t('chat.leave') }}
            </button>
        </div>
    </div>
</template>
