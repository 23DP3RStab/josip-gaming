<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    summary: { type: Object, required: true },
});

const accuracyColor = computed(() => {
    const rate = props.summary.reports_issued.accuracy_rate;
    if (rate === null || rate === undefined) return 'text-app-muted bg-app-bg';
    if (rate >= 70) return 'text-emerald-500 bg-emerald-500/15';
    if (rate >= 40) return 'text-amber-500 bg-amber-500/15';
    return 'text-red-500 bg-red-500/15';
});

const accuracyBarColor = computed(() => {
    const rate = props.summary.reports_issued.accuracy_rate;
    if (rate === null || rate === undefined) return 'bg-app-border';
    if (rate >= 70) return 'bg-emerald-500';
    if (rate >= 40) return 'bg-amber-500';
    return 'bg-red-500';
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Reports Issued + Reporter Accuracy -->
        <div class="bg-app-surface p-5 rounded-2xl border border-app-border shadow-lg space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                        {{ t('admin.history.summary.reports_issued') }}
                    </p>
                    <p class="text-3xl font-black text-blue-500 mt-1">
                        {{ summary.reports_issued.total }}
                    </p>
                </div>

                <div class="text-right">
                    <p class="text-[10px] font-black uppercase text-app-muted">
                        {{ t('admin.history.summary.accuracy') }}
                    </p>
                    <span
                        :class="[
                            'inline-block mt-1 px-2.5 py-0.5 rounded-full text-xs font-black',
                            accuracyColor,
                        ]"
                    >
                        {{
                            summary.reports_issued.accuracy_rate !== null
                                ? `${summary.reports_issued.accuracy_rate}%`
                                : '—'
                        }}
                    </span>
                </div>
            </div>

            <div class="w-full h-1.5 rounded-full bg-app-bg overflow-hidden">
                <div
                    :class="['h-full rounded-full transition-all', accuracyBarColor]"
                    :style="{ width: `${summary.reports_issued.accuracy_rate ?? 0}%` }"
                />
            </div>

            <div class="grid grid-cols-2 gap-2 text-[11px]">
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-emerald-500 font-bold">{{ t('admin.history.summary.valid') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_issued.valid }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-app-muted font-bold">{{ t('admin.history.summary.dismissed') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_issued.dismissed }}</span>
                </div>
                <div
                    :class="[
                        'p-2 rounded-lg border flex justify-between',
                        summary.reports_issued.fake > 0
                            ? 'bg-red-500/10 border-red-500/30'
                            : 'bg-app-bg border-app-border',
                    ]"
                >
                    <span class="text-red-500 font-bold">{{ t('admin.history.summary.fake') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_issued.fake }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-amber-500 font-bold">{{ t('admin.history.summary.pending') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_issued.pending }}</span>
                </div>
            </div>
        </div>

        <!-- Times Reported -->
        <div class="bg-app-surface p-5 rounded-2xl border border-app-border shadow-lg space-y-4">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                    {{ t('admin.history.summary.times_reported') }}
                </p>
                <p class="text-3xl font-black text-red-500 mt-1">
                    {{ summary.reports_received.total }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-2 text-[11px]">
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-red-400 font-bold">{{ t('admin.history.summary.upheld') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_received.upheld }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-app-muted font-bold">{{ t('admin.history.summary.dismissed') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_received.dismissed }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-emerald-500 font-bold">{{ t('admin.history.summary.fake') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_received.fake }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-amber-500 font-bold">{{ t('admin.history.summary.pending') }}</span>
                    <span class="font-black text-app-text">{{ summary.reports_received.pending }}</span>
                </div>
            </div>
        </div>

        <!-- Penalties Received Breakdown -->
        <div class="bg-app-surface p-5 rounded-2xl border border-app-border shadow-lg space-y-4">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                    {{ t('admin.history.summary.penalties_received') }}
                </p>
                <p class="text-3xl font-black text-amber-500 mt-1">
                    {{ summary.penalties.total }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-2 text-[11px]">
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-amber-500 font-bold">{{ t('admin.history.summary.warnings') }}</span>
                    <span class="font-black text-app-text">{{ summary.penalties.warnings }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-orange-400 font-bold">{{ t('admin.history.summary.mutes') }}</span>
                    <span class="font-black text-app-text">{{ summary.penalties.mutes }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-red-400 font-bold">{{ t('admin.history.summary.temp_bans') }}</span>
                    <span class="font-black text-app-text">{{ summary.penalties.temp_bans }}</span>
                </div>
                <div class="p-2 rounded-lg bg-app-bg border border-app-border flex justify-between">
                    <span class="text-red-500 font-bold">{{ t('admin.history.summary.perm_bans') }}</span>
                    <span class="font-black text-app-text">{{ summary.penalties.perm_bans }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
