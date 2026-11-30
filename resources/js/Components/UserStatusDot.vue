<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    status: { type: String, default: 'offline' },
    size: { type: String, default: 'sm' },
});

const normalized = computed(() => {
    if (props.status === 'online' || props.status === 'dnd') {
        return props.status;
    }
    return 'offline';
});

const sizeClass = computed(() => {
    if (props.size === 'xs') return 'w-2 h-2';
    if (props.size === 'md') return 'w-3 h-3';
    return 'w-2.5 h-2.5';
});

const label = computed(() => t(`status.${normalized.value}`));
</script>

<template>
    <span
        v-if="normalized === 'online'"
        :class="['inline-block rounded-full bg-emerald-500 shrink-0', sizeClass]"
        :title="label"
        :aria-label="label"
    />
    <span
        v-else-if="normalized === 'dnd'"
        :class="['inline-flex items-center justify-center rounded-full bg-red-500 shrink-0', sizeClass]"
        :title="label"
        :aria-label="label"
    >
        <span class="w-[60%] h-[2px] rounded-full bg-white" />
    </span>
    <span
        v-else
        :class="[
            'inline-block rounded-full border-2 border-slate-400 dark:border-slate-500 bg-transparent shrink-0',
            sizeClass,
        ]"
        :title="label"
        :aria-label="label"
    />
</template>
