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
});

const emit = defineEmits(['close']);

const form = useForm({
    days: 7,
    reason: '',
});

watch(
    () => props.show,
    (open) => {
        if (open) {
            form.reset();
            form.clearErrors();
        }
    },
);

const submit = () => {
    if (!props.user) return;
    form.post(route('admin.user.ban', props.user.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <form class="bg-app-surface p-6 text-app-text space-y-4" @submit.prevent="submit">
            <h2 class="text-lg font-bold text-app-text">
                {{ t('admin.users.ban_modal_title', { name: user?.name || '' }) }}
            </h2>

            <div>
                <label class="block text-xs font-bold uppercase text-app-muted mb-1">
                    {{ t('admin.users.ban_days') }}
                </label>
                <input
                    v-model.number="form.days"
                    type="number"
                    min="1"
                    max="3650"
                    required
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.days" class="mt-1" />
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-app-muted mb-1">
                    {{ t('admin.users.ban_reason') }}
                </label>
                <textarea
                    v-model="form.reason"
                    rows="3"
                    required
                    :placeholder="t('admin.users.ban_reason_placeholder')"
                    class="w-full rounded-lg border border-app-border bg-app-bg text-sm text-app-text"
                />
                <InputError :message="form.errors.reason" class="mt-1" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <SecondaryButton type="button" @click="emit('close')">
                    {{ t('common.cancel') }}
                </SecondaryButton>
                <DangerButton type="submit" :disabled="form.processing">
                    {{ t('admin.users.confirm_ban') }}
                </DangerButton>
            </div>
        </form>
    </Modal>
</template>
