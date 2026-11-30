<script setup>
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    users: { type: Array, default: () => [] },
    currentUserId: { type: Number, required: true },
    allowReport: { type: Boolean, default: true },
});

const emit = defineEmits(['report-user']);
</script>

<template>
    <div class="px-4 py-3 border-b border-app-border bg-app-bg/40 flex items-center gap-2 overflow-x-auto no-scrollbar">
        <span
            v-for="user in users"
            :key="user.id"
            class="text-xs px-2.5 py-1 bg-app-surface rounded-full border border-app-border text-app-text inline-flex items-center gap-1.5 shrink-0"
        >
            <span
                :class="[
                    'w-1.5 h-1.5 rounded-full',
                    user.id === currentUserId ? 'bg-blue-500' : 'bg-emerald-500',
                ]"
            />
            <span class="font-medium">{{ user.name }}</span>
            <span
                v-if="user.role === 'admin'"
                class="px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-500 font-black uppercase text-[9px]"
            >
                ADMIN
            </span>
            <button
                v-if="allowReport && user.id !== currentUserId"
                type="button"
                class="inline-flex items-center justify-center w-5 h-5 -mr-1 rounded-full text-app-muted hover:bg-red-500/15 hover:text-red-500 transition"
                :title="t('chat.report')"
                @click="emit('report-user', user)"
            >
                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" />
                    <line x1="4" y1="22" x2="4" y2="15" />
                </svg>
            </button>
        </span>
    </div>
</template>
