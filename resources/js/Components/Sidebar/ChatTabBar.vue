<script setup>
import { router } from '@inertiajs/vue3';
import { useTabStore } from '@/Stores/tabStore';

const tabStore = useTabStore();

const handleCloseTab = (id) => {
    const isCurrentTab = route().current('chat.show', { conversation: id });
    const nextTab = tabStore.removeTab(id);

    if (isCurrentTab) {
        router.visit(nextTab ? route('chat.show', nextTab.id) : route('dashboard'));
    }
};
</script>

<template>
    <div class="h-10 shrink-0 bg-app-sidebar flex items-center border-b border-app-border overflow-x-auto no-scrollbar shadow-sm">
        <div
            v-for="tab in tabStore.openTabs"
            :key="tab.id"
            :class="[
                'group flex items-center px-4 h-full border-r border-app-border text-xs cursor-pointer whitespace-nowrap transition',
                route().current('chat.show', { conversation: tab.id })
                    ? 'bg-app-bg text-blue-500 border-t-2 border-t-blue-500 font-bold'
                    : 'text-app-muted hover:bg-app-bg/50',
            ]"
            @click="router.visit(route('chat.show', tab.id))"
        >
            <span>{{ tab.name }}</span>
            <button
                type="button"
                class="ml-3 opacity-0 group-hover:opacity-100 hover:text-red-500 transition"
                @click.stop="handleCloseTab(tab.id)"
            >
                ×
            </button>
        </div>
    </div>
</template>
