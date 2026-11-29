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
    <div class="p-4 border-b border-app-border flex gap-2 overflow-x-auto no-scrollbar">
        <span
            v-for="user in users"
            :key="user.id"
            class="text-[10px] px-3 py-1 bg-app-bg rounded-full border border-app-border text-app-text flex items-center gap-1.5"
        >
            <span>{{ user.name }}</span>
            <span
                v-if="user.role === 'admin'"
                class="px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-500 font-black uppercase text-[9px]"
            >
                ADMIN
            </span>
            <span v-if="user.id === currentUserId" class="text-blue-500 font-black">●</span>
            <button
                v-if="allowReport && user.id !== currentUserId"
                type="button"
                class="ml-1 text-red-500/70 hover:text-red-500 font-bold"
                :title="t('chat.report')"
                @click="emit('report-user', user)"
            >
                !
            </button>
        </span>
    </div>
</template>
