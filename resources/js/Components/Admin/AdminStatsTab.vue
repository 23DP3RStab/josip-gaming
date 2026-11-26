<script setup>
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    stats: { type: Object, required: true },
});
</script>

<template>
    <div class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg">
                <p class="text-xs text-app-muted font-bold uppercase mb-2">
                    {{ t('admin.stats.total_players') }}
                </p>
                <p class="text-4xl font-black text-blue-500">{{ stats.total_users }}</p>
            </div>
            <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg">
                <p class="text-xs text-app-muted font-bold uppercase mb-2">
                    {{ t('admin.stats.lobbies') }}
                </p>
                <p class="text-4xl font-black text-indigo-500">{{ stats.total_matches }}</p>
            </div>
            <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg">
                <p class="text-xs text-app-muted font-bold uppercase mb-2">
                    {{ t('admin.stats.messages') }}
                </p>
                <p class="text-4xl font-black text-emerald-500">{{ stats.total_messages }}</p>
            </div>
            <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg">
                <p class="text-xs text-app-muted font-bold uppercase mb-2">
                    {{ t('admin.stats.pending_reports') }}
                </p>
                <p class="text-4xl font-black text-amber-500">{{ stats.pending_reports }}</p>
            </div>
        </div>

        <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg">
            <h2 class="text-lg font-bold text-app-text mb-6">
                {{ t('admin.stats.game_distribution') }}
            </h2>

            <p v-if="!stats.game_distribution?.length" class="text-sm text-app-muted italic">
                {{ t('admin.stats.no_data') }}
            </p>

            <div v-else class="space-y-4">
                <div v-for="item in stats.game_distribution" :key="item.game_id">
                    <div class="flex justify-between text-xs mb-1 font-bold text-app-text">
                        <span>{{ item.game_name }}</span>
                        <span class="text-app-muted">
                            {{ t('admin.stats.accounts_count', { count: item.total }) }} ({{ item.percentage }}%)
                        </span>
                    </div>
                    <div class="w-full bg-app-bg rounded-full h-2 overflow-hidden">
                        <div
                            class="bg-blue-600 h-2 rounded-full transition-all"
                            :style="{ width: `${Math.min(100, item.percentage)}%` }"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
