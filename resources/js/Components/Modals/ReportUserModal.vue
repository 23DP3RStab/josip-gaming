<script setup>
import { computed, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';

const { t } = useI18n();
const page = usePage();

const reportBan = computed(() => page.props.auth?.reportBan || null);
const reportBanUntilFormatted = computed(() => {
    if (!reportBan.value?.until) return '';
    return new Date(reportBan.value.until).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' });
});

const props = defineProps({
    show: { type: Boolean, default: false },
    user: { type: Object, default: null },
    conversationId: { type: Number, default: null },
    reportedMessage: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const form = useForm({
    reported_id: null,
    conversation_id: null,
    reported_message_id: null,
    reason: '',
    details: '',
});

watch(
    () => props.show,
    (open) => {
        if (open) {
            form.reset();
            form.clearErrors();
            form.reported_id = props.user?.id ?? null;
            form.conversation_id = props.conversationId;
            form.reported_message_id = props.reportedMessage?.id ?? null;
        }
    },
);

const submit = () => {
    form.post(route('report.store'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <form class="bg-app-surface p-6 text-app-text space-y-4" @submit.prevent="submit">
            <div>
                <h2 class="text-lg font-bold text-app-text">
                    {{
                        reportedMessage
                            ? t('chat.report_message_title', { name: user?.name || '' })
                            : t('chat.report_prompt', { name: user?.name || '' })
                    }}
                </h2>
                <p v-if="conversationId" class="text-[11px] text-app-muted mt-0.5">
                    {{ t('chat.report_context_note') }}
                </p>
            </div>

            <div
                v-if="reportBan"
                class="p-3.5 rounded-xl bg-red-500/10 border border-red-500/35 text-xs text-red-400 space-y-1"
            >
                <p class="font-black uppercase text-[10px] text-red-500">
                    {{ t('reputation.report_ban_active_title') }}
                </p>
                <p class="text-app-text">
                    {{
                        t('reputation.report_ban_notice', {
                            until: reportBanUntilFormatted,
                            reason: reportBan.reason || '',
                        })
                    }}
                </p>
            </div>

            <div
                v-if="reportedMessage"
                class="p-3 rounded-xl bg-red-500/10 border border-red-500/30 space-y-1"
            >
                <p class="text-[10px] font-black uppercase text-red-400">
                    {{ t('chat.pinned_message') }}
                </p>
                <p class="text-xs text-app-text whitespace-pre-line break-words">
                    "{{ reportedMessage.message_text }}"
                </p>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-app-muted mb-1">
                    {{ t('chat.report_reason') }}
                </label>
                <input
                    v-model="form.reason"
                    type="text"
                    required
                    :placeholder="t('chat.report_reason_placeholder')"
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.reason" class="mt-1" />
                <InputError :message="form.errors.reported_message_id" class="mt-1" />
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-app-muted mb-1">
                    {{ t('chat.report_details') }}
                </label>
                <textarea
                    v-model="form.details"
                    rows="3"
                    :placeholder="t('chat.report_details_placeholder')"
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.details" class="mt-1" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton type="button" @click="emit('close')">
                    {{ t('common.cancel') }}
                </SecondaryButton>
                <DangerButton type="submit" :disabled="form.processing || Boolean(reportBan)">
                    {{ t('chat.submit_report') }}
                </DangerButton>
            </div>
        </form>
    </Modal>
</template>
