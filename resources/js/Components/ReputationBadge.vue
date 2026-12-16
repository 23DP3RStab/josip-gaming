<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    score: { type: Number, default: 50 },
    tier: { type: String, default: '' },
    size: { type: String, default: 'xs' },
    showLabel: { type: Boolean, default: false },
});

const resolvedTier = computed(() => {
    if (props.tier) return props.tier;
    if (props.score <= 24) return 'low_trust';
    if (props.score <= 49) return 'cautious';
    if (props.score <= 74) return 'good';
    return 'trusted';
});

const colorClasses = computed(() => {
    if (resolvedTier.value === 'trusted') {
        return 'bg-emerald-500/15 text-emerald-500 border-emerald-500/30';
    }
    if (resolvedTier.value === 'good') {
        return 'bg-blue-500/15 text-blue-500 border-blue-500/30';
    }
    if (resolvedTier.value === 'cautious') {
        return 'bg-amber-500/15 text-amber-500 border-amber-500/30';
    }
    return 'bg-red-500/15 text-red-500 border-red-500/30';
});

const sizeClasses = computed(() => {
    if (props.size === 'md') return 'px-2.5 py-1 text-xs gap-1.5';
    if (props.size === 'sm') return 'px-2 py-0.5 text-[10px] gap-1';
    return 'px-1.5 py-0.5 text-[9px] gap-1';
});

const tierLabel = computed(() => t(`reputation.tiers.${resolvedTier.value}`));
const tooltip = computed(() => `${t('reputation.label')}: ${props.score}/100 (${tierLabel.value})`);
</script>

<template>
    <span
        :class="[
            'inline-flex items-center rounded-md border font-black tracking-wide shrink-0 leading-none select-none',
            colorClasses,
            sizeClasses,
        ]"
        :title="tooltip"
    >
        <svg
            class="w-2.5 h-2.5 shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.4"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
        </svg>
        <span class="font-mono">{{ score }}</span>
        <span v-if="showLabel" class="uppercase">{{ tierLabel }}</span>
    </span>
</template>
