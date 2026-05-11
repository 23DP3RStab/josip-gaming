<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    stats: Object,
    users: Array
});

const toggleRole = (userId) => {
    router.patch(route('admin.user.role', userId));
};
</script>

<template>
    <Head title="Admin Panel" />
    <AuthenticatedLayout>
        <div class="p-8 space-y-10">
            <div>
                <h1 class="text-3xl font-black text-white uppercase tracking-tighter">Admin Control Center</h1>
                <p class="text-gray-500">System statistics and user management.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                    <p class="text-xs text-gray-500 font-bold uppercase mb-2">Total Players</p>
                    <p class="text-4xl font-black text-blue-500">{{ stats.total_users }}</p>
                </div>
                <div class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                    <p class="text-xs text-gray-500 font-bold uppercase mb-2">Lobbies Created</p>
                    <p class="text-4xl font-black text-indigo-500">{{ stats.total_matches }}</p>
                </div>
                <div class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                    <p class="text-xs text-gray-500 font-bold uppercase mb-2">Messages Sent</p>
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

            <div class="bg-gray-800 rounded-2xl border border-gray-700 overflow-hidden shadow-xl">
                <table class="w-full text-left">
                    <thead class="bg-gray-900/50 text-[10px] text-gray-500 uppercase font-black tracking-widest">
                        <tr>
                            <th class="p-4">User</th>
                            <th class="p-4">Role</th>
                            <th class="p-4">Accounts</th>
                            <th class="p-4">Chats</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700 text-sm">
                        <tr v-for="user in users" :key="user.id" class="hover:bg-gray-700/30 transition">
                            <td class="p-4 font-bold">{{ user.name }} <br> <span class="text-[10px] text-gray-500 font-normal">{{ user.email }}</span></td>
                            <td class="p-4 uppercase font-black text-[10px]" :class="user.role === 'admin' ? 'text-blue-500' : 'text-gray-400'">{{ user.role }}</td>
                            <td class="p-4 text-gray-400">{{ user.game_accounts_count }}</td>
                            <td class="p-4 text-gray-400">{{ user.conversations_count }}</td>
                            <td class="p-4 text-right">
                                <button @click="toggleRole(user.id)" class="text-[10px] font-bold text-gray-500 hover:text-white underline">
                                    {{ user.role === 'admin' ? 'MAKE USER' : 'MAKE ADMIN' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
