<script setup>
import { computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    conversationId: { type: Number, required: true },
    conversationType: { type: String, default: 'lobby' },
    isExpired: { type: Boolean, default: false },
    isClosed: { type: Boolean, default: false },
    isBlockedPrivate: { type: Boolean, default: false },
    blockedByMe: { type: Boolean, default: false },
    otherUserId: { type: Number, default: null },
    mute: { type: Object, default: null },
});

const emit = defineEmits(['sent']);

const form = useForm({ message_text: '' });

const isMutedHere = computed(() => Boolean(props.mute) && props.conversationType !== 'report');
const isDisabled = computed(
    () => props.isClosed || props.isExpired || props.isBlockedPrivate || isMutedHere.value,
);

const mutedUntilFormatted = computed(() => {
    if (!props.mute?.until) return '';
    return new Date(props.mute.until).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' });
});

const unblockOther = () => {
    if (!props.otherUserId) return;
    router.delete(route('blocks.destroy', props.otherUserId), { preserveScroll: true });
};

const submit = () => {
    if (isDisabled.value || !form.message_text.trim()) return;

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
    <div v-if="isClosed" class="p-4 bg-app-bg/50 border-t border-app-border text-center text-xs text-app-muted">
        {{ t('chat.closed_report_notice') }}
    </div>

    <div v-else-if="isExpired" class="p-4 bg-app-bg/50 border-t border-app-border text-center text-xs text-app-muted">
        {{ t('chat.expired_notice') }}
    </div>

    <div
        v-else-if="isBlockedPrivate"
        class="p-4 bg-red-500/10 border-t border-red-500/25 flex flex-wrap items-center justify-center gap-3 text-xs text-red-400 font-medium"
    >
        <span>
            {{ blockedByMe ? t('blocks.dm_blocked_by_me') : t('blocks.dm_blocked_by_other') }}
        </span>
        <button
            v-if="blockedByMe && otherUserId"
            type="button"
            class="px-3 py-1 rounded-lg bg-app-surface border border-app-border text-app-text hover:border-blue-500/50 text-[11px] font-bold transition"
            @click="unblockOther"
        >
            {{ t('blocks.unblock') }}
        </button>
    </div>

    <div
        v-else-if="isMutedHere"
        class="p-4 bg-red-500/10 border-t border-red-500/30 text-center text-xs text-red-400 font-medium"
    >
        {{ t('chat.muted_notice', { until: mutedUntilFormatted, reason: mute?.reason || '' }) }}
    </div>

    <form
        v-else
        class="p-3.5 bg-app-bg/40 border-t border-app-border flex items-center gap-2.5"
        @submit.prevent="submit"
    >
        <input
            v-model="form.message_text"
            type="text"
            :placeholder="conversationType === 'report' ? t('chat.report_message_placeholder') : t('chat.message_placeholder')"
            class="flex-1 bg-app-bg border border-app-border rounded-xl px-4 py-2.5 text-sm text-app-text placeholder:text-app-muted focus:border-blue-500 focus:ring-blue-500"
        />
        <button
            type="submit"
            :disabled="form.processing || !form.message_text.trim()"
            class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 px-5 py-2.5 rounded-xl font-bold text-white shadow-sm uppercase text-xs transition"
        >
            <span>{{ t('common.send') }}</span>
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="22" y1="2" x2="11" y2="13" />
                <polygon points="22 2 15 22 11 13 2 9 22 2" />
            </svg>
        </button>
    </form>
</template>
