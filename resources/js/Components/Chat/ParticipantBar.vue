<script setup>
import { useI18n } from 'vue-i18n';
import UserStatusDot from '@/Components/UserStatusDot.vue';
import ReputationBadge from '@/Components/ReputationBadge.vue';

const { t } = useI18n();

defineProps({
    users: { type: Array, default: () => [] },
    currentUserId: { type: Number, required: true },
    allowReport: { type: Boolean, default: true },
    allowBlock: { type: Boolean, default: true },
    allowFeedback: { type: Boolean, default: false },
});

const emit = defineEmits(['report-user', 'block-user', 'unblock-user', 'rate-user']);

const formatShortDate = (iso) => {
    if (!iso) return '';
    return new Date(iso).toLocaleDateString([], { dateStyle: 'short' });
};
</script>

<template>
    <div class="px-4 py-3 border-b border-app-border bg-app-bg/40 flex items-center gap-2 overflow-x-auto no-scrollbar">
        <span
            v-for="user in users"
            :key="user.id"
            class="text-xs px-2.5 py-1 bg-app-surface rounded-full border border-app-border text-app-text inline-flex items-center gap-1.5 shrink-0"
        >
            <UserStatusDot :status="user.status || 'online'" size="xs" />
            <span class="font-medium">{{ user.name }}</span>
            <ReputationBadge
                :score="user.reputation_score ?? 50"
                :tier="user.reputation_tier"
                size="xs"
            />
            <span
                v-if="user.role === 'admin'"
                class="px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-500 font-black uppercase text-[9px]"
            >
                ADMIN
            </span>
            <span
                v-if="user.is_blocked"
                class="px-1.5 py-0.5 rounded bg-red-500/15 text-red-500 font-black uppercase text-[9px]"
            >
                {{ t('blocks.blocked_badge') }}
            </span>

            <button
                v-if="allowFeedback && user.id !== currentUserId && !user.feedback_cooldown_until"
                type="button"
                :class="[
                    'inline-flex items-center justify-center w-5 h-5 rounded-full transition',
                    user.my_feedback?.rating === 1
                        ? 'bg-emerald-500/20 text-emerald-500 hover:bg-emerald-500/30'
                        : user.my_feedback?.rating === -1
                          ? 'bg-red-500/20 text-red-500 hover:bg-red-500/30'
                          : 'text-app-muted hover:bg-emerald-500/15 hover:text-emerald-500',
                ]"
                :title="
                    user.my_feedback
                        ? t('feedback.edit_rating_tooltip')
                        : t('feedback.rate_teammate')
                "
                @click="emit('rate-user', user)"
            >
                <svg
                    v-if="user.my_feedback?.rating === -1"
                    class="w-3 h-3"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M17 14V2" />
                    <path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z" />
                </svg>
                <svg
                    v-else
                    class="w-3 h-3"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <path d="M7 10v12" />
                    <path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z" />
                </svg>
            </button>

            <span
                v-else-if="allowFeedback && user.id !== currentUserId && user.feedback_cooldown_until"
                class="inline-flex items-center justify-center w-5 h-5 rounded-full text-app-muted/40 cursor-not-allowed"
                :title="t('feedback.cooldown_tooltip', { date: formatShortDate(user.feedback_cooldown_until) })"
            >
                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9" />
                    <polyline points="12 7 12 12 15 15" />
                </svg>
            </span>

            <button
                v-if="allowBlock && user.id !== currentUserId && !user.is_blocked"
                type="button"
                class="inline-flex items-center justify-center w-5 h-5 rounded-full text-app-muted hover:bg-red-500/15 hover:text-red-500 transition"
                :title="t('blocks.block_user')"
                @click="emit('block-user', user)"
            >
                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9" />
                    <line x1="5.6" y1="5.6" x2="18.4" y2="18.4" />
                </svg>
            </button>

            <button
                v-else-if="allowBlock && user.id !== currentUserId && user.is_blocked"
                type="button"
                class="px-1.5 py-0.5 rounded-full text-[9px] font-bold uppercase text-blue-500 hover:bg-blue-500/15 transition"
                :title="t('blocks.unblock')"
                @click="emit('unblock-user', user)"
            >
                {{ t('blocks.unblock') }}
            </button>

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
