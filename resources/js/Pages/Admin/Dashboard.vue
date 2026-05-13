<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const props = defineProps({ stats: Object, users: Object, reports: Array, games: Array, filters: Object });

const activeTab = ref(props.filters.tab || 'stats');

const userSearch = ref(props.filters.search || '');
const gameSearch = ref(props.filters.game_search || '');
const reportStatus = ref(props.filters.report_status || '');

const applyFilters = () => {
    router.get(route('admin.dashboard'), {
        tab: activeTab.value,
        search: userSearch.value,
        game_search: gameSearch.value,
        report_status: reportStatus.value,
        sort_by: props.filters.sort_by,
        sort_dir: props.filters.sort_dir
    }, { preserveState: true, replace: true, preserveScroll: true });
};

const switchTab = (tabName) => {
    activeTab.value = tabName;
    router.get(route('admin.dashboard'), {
        ...props.filters,
        tab: tabName
    }, { preserveState: true, replace: true, preserveScroll: true });
};

watch([userSearch, gameSearch, reportStatus], applyFilters);

const sortBy = (field) => {
    const dir = props.filters.sort_dir === 'asc' ? 'desc' : 'asc';
    router.get(route('admin.dashboard'), {
        ...props.filters,
        tab: activeTab.value,
        sort_by: field,
        sort_dir: dir
    }, { preserveState: true, preserveScroll: true });
};

const gameForm = useForm({ name: '', max_party_size: 5 });
const rankForm = useForm({ name: '' });

const toggleRole = (userId) => router.patch(route('admin.user.role', userId));
const ban = (userId) => {
    const reason = prompt('Reason for ban?');
    if (reason) router.post(route('admin.user.ban', userId), { reason, days: 7 });
};
const resolveReport = (id) => router.patch(route('admin.reports.resolve', id));
const addGame = () => gameForm.post(route('admin.games.store'), { onSuccess: () => gameForm.reset() });
const deleteGame = (id) => confirm('Delete game?') && router.delete(route('admin.games.destroy', id));
const addRank = (gameId) => rankForm.post(route('admin.ranks.store', gameId), { onSuccess: () => rankForm.reset() });
const deleteRank = (id) => router.delete(route('admin.ranks.destroy', id));
</script>

<template>
    <Head :title="t('admin.title')" />
    <AuthenticatedLayout>
        <div class="p-8 space-y-6">
            <div class="flex justify-between items-end">
                <div>
                    <h1 class="text-3xl font-black text-white uppercase tracking-tighter">{{ t('admin.title') }}</h1>
                    <div class="flex space-x-4 mt-4">
                        <button v-for="tab in ['stats', 'users', 'reports', 'games']" :key="tab" @click="switchTab(tab)"
                            :class="['text-xs font-black uppercase px-4 py-2 rounded-lg transition',
                            activeTab === tab ? 'bg-blue-600 text-white' : 'text-gray-500 hover:text-white']">
                            {{ t(`admin.tabs.${tab}`) }}
                        </button>
                    </div>
                </div>
                <a :href="route('admin.export')" class="px-4 py-2 bg-green-600 text-white text-[10px] font-bold rounded-lg shadow-lg hover:bg-green-700 uppercase">
                    {{ t('admin.export') }}
                </a>
            </div>

            <div v-if="activeTab === 'stats'" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                        <p class="text-xs text-gray-500 font-bold uppercase mb-2">Total Players</p>
                        <p class="text-4xl font-black text-blue-500">{{ stats.total_users }}</p>
                    </div>
                    <div class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                        <p class="text-xs text-gray-500 font-bold uppercase mb-2">Lobbies</p>
                        <p class="text-4xl font-black text-indigo-500">{{ stats.total_matches }}</p>
                    </div>
                    <div class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                        <p class="text-xs text-gray-500 font-bold uppercase mb-2">Messages</p>
                        <p class="text-4xl font-black text-green-500">{{ stats.total_messages }}</p>
                    </div>
                </div>
                <div class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                    <h2 class="text-lg font-bold mb-6 italic">Game Account Distribution</h2>
                    <div class="space-y-4">
                        <div v-for="item in stats.game_distribution" :key="item.game_id">
                            <div class="flex justify-between text-xs mb-1 font-bold">
                                <span>{{ item.game.name }}</span>
                                <span>{{ item.total }} accounts</span>
                            </div>
                            <div class="w-full bg-gray-900 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" :style="{ width: (item.total / stats.total_users * 100) + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="activeTab === 'users'" class="space-y-4">
                <input v-model="userSearch" :placeholder="t('common.search')" class="w-full max-w-md bg-gray-800 border-gray-700 rounded-xl text-sm" />
                <div class="bg-gray-800 rounded-2xl border border-gray-700 overflow-hidden shadow-xl">
                    <table class="w-full text-left">
                        <thead class="bg-gray-900/50 text-[10px] text-gray-500 uppercase font-black">
                            <tr>
                                <th @click="sortBy('name')" class="p-4 cursor-pointer hover:text-white group">User <span class="opacity-0 group-hover:opacity-100 ml-1">↕</span></th>
                                <th class="p-4">Role</th>
                                <th @click="sortBy('created_at')" class="p-4 cursor-pointer hover:text-white group">Joined <span class="opacity-0 group-hover:opacity-100 ml-1">↕</span></th>
                                <th class="p-4 text-right">{{ t('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700 text-sm">
                            <tr v-for="user in users.data" :key="user.id" class="hover:bg-gray-700/30 transition">
                                <td class="p-4">
                                    <span class="font-bold" :class="user.banned_until ? 'line-through text-red-500' : 'text-white'">{{ user.name }}</span>
                                    <p class="text-[10px] text-gray-500">{{ user.email }}</p>
                                </td>
                                <td class="p-4 text-[10px] font-black uppercase" :class="user.role === 'admin' ? 'text-blue-500' : 'text-gray-400'">{{ user.role }}</td>
                                <td class="p-4 text-gray-500">{{ new Date(user.created_at).toLocaleDateString() }}</td>
                                <td class="p-4 text-right space-x-2">
                                    <button @click="toggleRole(user.id)" class="text-[10px] text-gray-500 hover:text-white underline uppercase font-bold">{{ t('admin.users.role') }}</button>
                                    <button v-if="!user.banned_until" @click="ban(user.id)" class="text-[10px] text-red-500 hover:text-red-400 underline uppercase font-bold">{{ t('admin.users.ban') }}</button>
                                    <button v-else @click="router.post(route('admin.user.unban', user.id))" class="text-[10px] text-green-500 underline font-bold">{{ t('admin.users.unban') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-if="activeTab === 'reports'" class="space-y-4">
                <div class="flex gap-4">
                    <select v-model="reportStatus" class="bg-gray-800 border-gray-700 rounded-lg text-xs uppercase font-bold text-gray-400">
                        <option value="">{{ t('admin.filters.status_all') }}</option>
                        <option value="pending">{{ t('admin.filters.status_pending') }}</option>
                        <option value="resolved">{{ t('admin.filters.status_resolved') }}</option>
                    </select>
                </div>
                <div v-for="report in reports" :key="report.id" :class="['p-4 rounded-xl border flex justify-between items-center transition', report.status === 'resolved' ? 'bg-gray-900 border-gray-800 opacity-60' : 'bg-gray-800 border-red-900/30']">
                    <div>
                        <p class="text-xs font-black text-red-500 uppercase tracking-tighter">{{ report.reason }}</p>
                        <p class="text-white text-sm"><b>Target:</b> {{ report.reported.name }}</p>
                        <p class="text-gray-500 text-[10px]">By: {{ report.reporter.name }} | {{ report.status.toUpperCase() }}</p>
                    </div>
                    <button v-if="report.status === 'pending'" @click="resolveReport(report.id)" class="bg-blue-600 px-3 py-1 rounded text-[10px] font-black uppercase hover:bg-blue-500 transition">{{ t('admin.reports.resolve') }}</button>
                </div>
                <p v-if="reports.length === 0" class="text-center text-gray-600 italic py-10">No reports found matching criteria.</p>
            </div>

            <div v-if="activeTab === 'games'" class="space-y-8 pb-20">
                <div class="flex gap-4">
                    <input v-model="gameSearch" :placeholder="t('admin.filters.search_games')" class="flex-1 max-w-md bg-gray-800 border-gray-700 rounded-xl text-sm" />
                </div>

                <form @submit.prevent="addGame" class="bg-gray-800 p-6 rounded-2xl border border-gray-700 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div>
                        <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('admin.games.game_name') }}</label>
                        <input v-model="gameForm.name" class="w-full bg-gray-900 border-none rounded-lg mt-1 text-sm" />
                    </div>
                    <div>
                        <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('admin.games.party_size') }}</label>
                        <input type="number" v-model="gameForm.max_party_size" class="w-full bg-gray-900 border-none rounded-lg mt-1 text-sm" />
                    </div>
                    <button class="bg-blue-600 py-2 rounded-lg font-black text-xs uppercase">{{ t('admin.games.add_game') }}</button>
                </form>

                <div class="grid grid-cols-1 gap-6">
                    <div v-for="game in games" :key="game.id" class="bg-gray-800 rounded-2xl border border-gray-700 overflow-hidden shadow-xl">
                        <div class="p-4 bg-gray-900/50 border-b border-gray-700 flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-black text-white uppercase">{{ game.name }}</h3>
                                <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest">Size: {{ game.max_party_size }}</p>
                            </div>
                            <button @click="deleteGame(game.id)" class="text-[10px] text-red-500 hover:text-red-400 font-bold uppercase underline transition">Delete</button>
                        </div>
                        <div class="p-6">
                            <p class="text-[10px] text-gray-500 uppercase font-black mb-4 tracking-tighter">Registered Ranks</p>
                            <div class="flex flex-wrap gap-2 mb-6">
                                <div v-for="rank in game.ranks" :key="rank.id" class="px-3 py-1 bg-gray-900 border border-gray-700 rounded-full flex items-center group">
                                    <span class="text-xs font-bold text-gray-300">{{ rank.name }}</span>
                                    <button @click="deleteRank(rank.id)" class="ml-2 text-red-900 group-hover:text-red-500 transition font-black">×</button>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <input v-model="rankForm.name" :placeholder="t('admin.games.rank_name')" class="flex-1 bg-gray-900 border-none rounded-lg text-xs" />
                                <button @click="addRank(game.id)" class="bg-gray-700 px-4 py-1 rounded-lg text-[10px] font-black uppercase hover:bg-gray-600 transition">{{ t('admin.games.add_rank') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
