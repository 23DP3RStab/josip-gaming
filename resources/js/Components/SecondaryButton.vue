<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center rounded-lg border border-app-border bg-app-bg px-4 py-2 text-xs font-bold uppercase tracking-widest text-app-text shadow-sm transition duration-150 ease-in-out hover:bg-app-sidebar focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-25"
    >
        <slot />
    </button>
</template>
