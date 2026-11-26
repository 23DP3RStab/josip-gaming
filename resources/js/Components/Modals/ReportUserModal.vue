<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';

const { t } = useI18n();

const props = defineProps({
    show: { type: Boolean, default: false },
    user: { type: Object, default: null },
    conversationId: { type: Number, default: null },
});

const emit = defineEmits(['close']);

const form = useForm({
    reported_id: null,
    conversation_id: null,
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
            <h2 class="text-lg font-bold text-app-text">
                {{ t('chat.report_prompt', { name: user?.name || '' }) }}
            </h2>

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
                <DangerButton type="submit" :disabled="form.processing">
                    {{ t('chat.submit_report') }}
                </DangerButton>
            </div>
        </form>
    </Modal>
</template>
