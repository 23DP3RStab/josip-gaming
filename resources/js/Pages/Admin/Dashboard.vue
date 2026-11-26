<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminStatsTab from '@/Components/Admin/AdminStatsTab.vue';
import AdminUsersTab from '@/Components/Admin/AdminUsersTab.vue';
import AdminReportsTab from '@/Components/Admin/AdminReportsTab.vue';
import AdminGamesTab from '@/Components/Admin/AdminGamesTab.vue';

const { t } = useI18n();

const props = defineProps({
    stats: { type: Object, required: true },
    users: { type: Object, required: true },
    reports: { type: Array, default: () => [] },
    games: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
});

const tabs = ['stats', 'users', 'reports', 'games'];
const activeTab = ref(props.filters.tab || 'stats');

const updateFilters = (patch) => {
    router.get(
        route('admin.dashboard'),
        {
            ...props.filters,
            tab: activeTab.value,
            ...patch,
        },
        { preserveState: true, replace: true, preserveScroll: true },
    );
};

const switchTab = (tabName) => {
    activeTab.value = tabName;
    updateFilters({ tab: tabName });
};

const handleSortChange = (field) => {
    const dir = props.filters.sort_by === field && props.filters.sort_dir === 'asc' ? 'desc' : 'asc';
    updateFilters({ sort_by: field, sort_dir: dir });
};
</script>

<template>
    <Head :title="t('admin.title')" />

    <AuthenticatedLayout>
        <div class="p-8 space-y-6">
            <div class="flex flex-wrap gap-4 justify-between items-end">
                <div>
                    <h1 class="text-3xl font-black text-app-text uppercase tracking-tighter">
                        {{ t('admin.title') }}
                    </h1>
                    <div class="flex flex-wrap gap-2 mt-4">
                        <button
                            v-for="tab in tabs"
                            :key="tab"
                            type="button"
                            :class="[
                                'text-xs font-black uppercase px-4 py-2 rounded-lg transition',
                                activeTab === tab
                                    ? 'bg-blue-600 text-white shadow'
                                    : 'text-app-muted hover:text-app-text bg-app-surface border border-app-border',
                            ]"
                            @click="switchTab(tab)"
                        >
                            {{ t(`admin.tabs.${tab}`) }}
                        </button>
                    </div>
                </div>

                <a
                    :href="route('admin.export')"
                    class="px-4 py-2 bg-emerald-600 text-white text-[10px] font-bold rounded-lg shadow-lg hover:bg-emerald-700 uppercase transition"
                >
                    {{ t('admin.export') }}
                </a>
            </div>

            <AdminStatsTab v-if="activeTab === 'stats'" :stats="stats" />

            <AdminUsersTab
                v-else-if="activeTab === 'users'"
                :users="users"
                :filters="filters"
                @filter-change="updateFilters"
                @sort-change="handleSortChange"
            />

            <AdminReportsTab
                v-else-if="activeTab === 'reports'"
                :reports="reports"
                :filters="filters"
                @filter-change="updateFilters"
            />

            <AdminGamesTab
                v-else-if="activeTab === 'games'"
                :games="games"
                :filters="filters"
                @filter-change="updateFilters"
            />
        </div>
    </AuthenticatedLayout>
</template>
