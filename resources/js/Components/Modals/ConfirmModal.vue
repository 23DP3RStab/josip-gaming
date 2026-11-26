<script setup>
import Modal from '@/Components/Modal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, required: true },
    message: { type: String, required: true },
    confirmLabel: { type: String, default: '' },
    danger: { type: Boolean, default: true },
    processing: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <div class="bg-app-surface p-6 text-app-text">
            <h2 class="text-lg font-bold text-app-text">{{ title }}</h2>
            <p class="mt-2 text-sm text-app-muted">{{ message }}</p>

            <div class="mt-6 flex justify-end gap-3">
                <SecondaryButton type="button" @click="emit('close')">
                    {{ t('common.cancel') }}
                </SecondaryButton>

                <DangerButton
                    v-if="danger"
                    type="button"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    {{ confirmLabel || t('common.confirm') }}
                </DangerButton>

                <PrimaryButton
                    v-else
                    type="button"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    {{ confirmLabel || t('common.confirm') }}
                </PrimaryButton>
            </div>
        </div>
    </Modal>
</template>
