<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    blockedUsers: { type: Array, default: () => [] },
});

const unblockingId = ref(null);

const formatDate = (iso) => {
    if (!iso) return '';
    return new Date(iso).toLocaleDateString([], { dateStyle: 'medium' });
};

const unblock = (user) => {
    unblockingId.value = user.id;
    router.delete(route('blocks.destroy', user.id), {
        preserveScroll: true,
        onFinish: () => {
            unblockingId.value = null;
        },
    });
};
</script>

<template>
    <section class="p-6 bg-app-surface border border-app-border rounded-2xl shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-black uppercase tracking-wider text-app-text">
                        {{ t('blocks.title') }}
                    </h2>
                    <span
                        v-if="blockedUsers.length > 0"
                        class="text-[10px] font-black px-2 py-0.5 rounded-md bg-red-500/15 text-red-500"
                    >
                        {{ blockedUsers.length }}
                    </span>
                </div>
                <p class="text-xs text-app-muted mt-0.5">
                    {{ t('blocks.description') }}
                </p>
            </div>
        </div>

        <div
            v-if="blockedUsers.length === 0"
            class="p-4 rounded-xl bg-app-bg border border-app-border text-xs text-app-muted text-center"
        >
            {{ t('blocks.empty') }}
        </div>

        <div v-else class="space-y-2">
            <div
                v-for="blocked in blockedUsers"
                :key="blocked.id"
                class="p-3.5 rounded-xl bg-app-bg border border-app-border flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 shrink-0 rounded-lg bg-red-500/15 text-red-500 flex items-center justify-center text-xs font-black">
                        {{ blocked.name.substring(0, 2).toUpperCase() }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-app-text truncate">{{ blocked.name }}</p>
                        <p v-if="blocked.blocked_at" class="text-[11px] text-app-muted">
                            {{ t('blocks.blocked_on', { date: formatDate(blocked.blocked_at) }) }}
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    :disabled="unblockingId === blocked.id"
                    class="px-3.5 py-1.5 rounded-lg bg-app-surface border border-app-border hover:border-blue-500/50 text-xs font-bold text-app-text transition disabled:opacity-50 shrink-0"
                    @click="unblock(blocked)"
                >
                    {{ t('blocks.unblock') }}
                </button>
            </div>
        </div>
    </section>
</template>
