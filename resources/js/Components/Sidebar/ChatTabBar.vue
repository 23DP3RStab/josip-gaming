<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useTabStore } from '@/Stores/tabStore';

const { t } = useI18n();
const page = usePage();
const tabStore = useTabStore();

const isDnd = computed(() => page.props.auth?.user?.status === 'dnd');

const isActiveTab = (id) => route().current('chat.show', { conversation: id });

const handleCloseTab = (id) => {
    const isCurrent = isActiveTab(id);
    const nextTab = tabStore.removeTab(id);

    if (isCurrent) {
        router.visit(nextTab ? route('chat.show', nextTab.id) : route('dashboard'));
    }
};
</script>

<template>
    <div class="h-11 shrink-0 bg-app-sidebar border-b border-app-border px-2.5 flex items-center gap-1.5 overflow-x-auto no-scrollbar">
        <Link
            :href="route('dashboard')"
            :title="t('dashboard.title')"
            :class="[
                'inline-flex items-center justify-center w-8 h-8 shrink-0 rounded-lg border transition',
                route().current('dashboard')
                    ? 'bg-app-surface text-blue-500 border-app-border shadow-sm'
                    : 'text-app-muted border-transparent hover:text-app-text hover:bg-app-surface/60',
            ]"
        >
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10.5L12 3l9 7.5" />
                <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5" />
            </svg>
        </Link>

        <div v-if="tabStore.openTabs.length > 0" class="h-5 w-px bg-app-border mx-0.5 shrink-0" />

        <div
            v-for="tab in tabStore.openTabs"
            :key="tab.id"
            :class="[
                'group h-8 pl-2.5 pr-1.5 rounded-lg border flex items-center gap-2 text-xs cursor-pointer whitespace-nowrap transition select-none shrink-0',
                isActiveTab(tab.id)
                    ? 'bg-app-surface text-app-text border-app-border shadow-sm font-semibold'
                    : 'bg-transparent text-app-muted border-transparent hover:bg-app-surface/60 hover:text-app-text',
            ]"
            @click="router.visit(route('chat.show', tab.id))"
        >
            <span
                v-if="tab.type === 'report' && tab.reportId"
                class="text-[10px] font-mono font-black px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-500 leading-none"
            >
                #{{ tab.reportId }}
            </span>
            <span
                v-else-if="tab.type === 'lobby'"
                class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"
            />
            <svg
                v-else
                class="w-3.5 h-3.5 shrink-0 opacity-60"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
            </svg>

            <span class="max-w-[140px] truncate">{{ tab.name }}</span>

            <span
                v-if="tab.hasUnread && !isActiveTab(tab.id)"
                :class="[
                    'w-2 h-2 rounded-full shrink-0',
                    isDnd ? 'bg-app-muted/60' : 'bg-blue-500',
                ]"
            />

            <button
                type="button"
                :aria-label="t('common.close')"
                :class="[
                    'inline-flex items-center justify-center w-5 h-5 shrink-0 rounded-md transition hover:bg-red-500/15 hover:text-red-500',
                    isActiveTab(tab.id)
                        ? 'opacity-65 hover:opacity-100'
                        : 'opacity-0 group-hover:opacity-100 focus:opacity-100',
                ]"
                @click.stop="handleCloseTab(tab.id)"
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                    <path
                        d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"
                    />
                </svg>
            </button>
        </div>

        <span
            v-if="tabStore.openTabs.length === 0"
            class="text-[11px] text-app-muted/70 px-2 select-none"
        >
            {{ t('sidebar.no_open_tabs') }}
        </span>
    </div>
</template>
