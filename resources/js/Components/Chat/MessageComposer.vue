<script setup>
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    conversationId: { type: Number, required: true },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['sent']);

const form = useForm({ message_text: '' });

const submit = () => {
    if (props.disabled || !form.message_text.trim()) return;

    form.post(route('chat.messages.store', props.conversationId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('sent');
        },
    });
};
</script>

<template>
    <div v-if="disabled" class="p-4 bg-app-bg/50 border-t border-app-border text-center text-xs text-app-muted">
        {{ t('chat.expired_notice') }}
    </div>

    <form
        v-else
        class="p-4 bg-app-bg/50 border-t border-app-border flex gap-2"
        @submit.prevent="submit"
    >
        <input
            v-model="form.message_text"
            type="text"
            :placeholder="t('chat.message_placeholder')"
            class="flex-1 bg-app-sidebar border border-app-border rounded-xl text-sm text-app-text placeholder:text-app-muted focus:ring-blue-500"
        />
        <button
            type="submit"
            :disabled="form.processing || !form.message_text.trim()"
            class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 px-6 py-2 rounded-xl font-bold text-white shadow-lg uppercase text-xs transition"
        >
            {{ t('common.send') }}
        </button>
    </form>
</template>
