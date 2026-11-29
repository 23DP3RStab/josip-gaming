<script setup>
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useTabStore } from '@/Stores/tabStore';
import PlayerSearch from './PlayerSearch.vue';

const { t } = useI18n();
const tabStore = useTabStore();

defineProps({
    user: { type: Object, required: true },
    activeLobby: { type: Object, default: null },
    conversations: { type: Array, default: () => [] },
    reportChats: { type: Array, default: () => [] },
    friends: { type: Array, default: () => [] },
    pendingRequests: { type: Array, default: () => [] },
});

const acceptFriend = (id) => router.post(route('friends.accept', id), {}, { preserveScroll: true });
const declineFriend = (id) => router.post(route('friends.decline', id), {}, { preserveScroll: true });
const startChatWithFriend = (friendId) => router.post(route('chat.private', friendId));

const openConversation = (conv) => {
    tabStore.addTab(conv);
    router.visit(route('chat.show', conv.id));
};
</script>

<template>
    <aside class="w-72 shrink-0 bg-app-sidebar border-l border-app-border flex flex-col shadow-xl">
        <div class="flex-1 p-4 space-y-6 overflow-y-auto no-scrollbar">
            <PlayerSearch />

            <section v-if="pendingRequests.length > 0">
                <p class="text-[10px] text-yellow-500 uppercase font-black mb-2 tracking-widest">
                    {{ t('sidebar.requests') }}
                </p>
                <div class="space-y-2">
                    <div
                        v-for="req in pendingRequests"
                        :key="req.id"
                        class="p-2 bg-app-bg rounded-lg border border-yellow-500/20 flex justify-between items-center"
                    >
                        <span class="text-xs font-bold text-app-text">{{ req.user?.name }}</span>
                        <div class="flex space-x-1">
                            <button
                                type="button"
                                class="bg-green-600 px-1.5 py-0.5 rounded text-xs text-white hover:bg-green-500 transition"
                                @click="acceptFriend(req.id)"
                            >
                                ✓
                            </button>
                            <button
                                type="button"
                                class="bg-red-600 px-1.5 py-0.5 rounded text-xs text-white hover:bg-red-500 transition"
                                @click="declineFriend(req.id)"
                            >
                                ×
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <section v-if="reportChats.length > 0" class="pb-3 border-b border-app-border">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[10px] text-amber-500 uppercase font-black tracking-widest">
                        {{ t('sidebar.report_chats') }}
                    </p>
                    <span class="text-[10px] font-black px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-500">
                        {{ reportChats.length }}
                    </span>
                </div>
                <div class="space-y-1.5">
                    <div
                        v-for="rc in reportChats"
                        :key="rc.id"
                        :class="[
                            'p-2.5 rounded-xl border cursor-pointer transition flex justify-between items-center gap-2 group',
                            rc.report_status === 'pending'
                                ? 'bg-amber-500/10 border-amber-500/40 hover:bg-amber-500/20'
                                : 'bg-app-bg/70 border-app-border hover:bg-app-bg opacity-80',
                        ]"
                        @click="openConversation(rc)"
                    >
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="text-[10px] font-mono font-black px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-500">
                                    #{{ rc.report_id }}
                                </span>
                                <span class="text-xs font-bold text-app-text truncate">
                                    {{ rc.reported_name || rc.game_name }}
                                </span>
                            </div>
                            <p class="text-[10px] text-app-muted mt-0.5 uppercase font-bold">
                                {{
                                    rc.report_status === 'pending'
                                        ? t('chat.report_open')
                                        : t('chat.report_resolved')
                                }}
                            </p>
                        </div>
                        <span
                            v-if="rc.has_unread"
                            class="w-2.5 h-2.5 shrink-0 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,1)]"
                        />
                    </div>
                </div>
            </section>

            <section v-if="activeLobby">
                <p class="text-[10px] text-indigo-400 uppercase font-black mb-2 tracking-widest">
                    {{ t('sidebar.active_match') }}
                </p>
                <div
                    class="p-3 rounded-xl bg-indigo-600/10 border border-indigo-500/50 cursor-pointer hover:bg-indigo-600/20 transition flex justify-between items-center group"
                    @click="openConversation(activeLobby)"
                >
                    <div>
                        <p class="text-sm font-black text-app-text group-hover:text-indigo-400">
                            {{ activeLobby.game_name }}
                        </p>
                        <p class="text-[10px] text-indigo-500 font-bold uppercase">{{ t('chat.lobby') }}</p>
                    </div>
                    <span
                        v-if="activeLobby.has_unread"
                        class="w-2.5 h-2.5 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,1)]"
                    />
                </div>
            </section>

            <section>
                <p class="text-[10px] text-app-muted uppercase font-bold mb-3 tracking-widest">
                    {{ t('sidebar.recent') }}
                </p>
                <div v-if="conversations.length === 0" class="text-xs text-app-muted italic">
                    {{ t('sidebar.no_conversations') }}
                </div>
                <div v-else class="space-y-1">
                    <template v-for="conv in conversations" :key="conv.id">
                        <div
                            v-if="!activeLobby || conv.id !== activeLobby.id"
                            class="p-2 rounded-lg hover:bg-app-bg cursor-pointer flex justify-between items-center transition group"
                            @click="openConversation(conv)"
                        >
                            <span class="text-sm text-app-muted group-hover:text-app-text truncate">
                                {{ conv.game_name || t('chat.group_chat') }}
                            </span>
                            <span
                                v-if="conv.has_unread"
                                class="w-2.5 h-2.5 shrink-0 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,1)]"
                            />
                        </div>
                    </template>
                </div>
            </section>

            <section>
                <p class="text-[10px] text-app-muted uppercase font-black mb-3 tracking-widest">
                    {{ t('sidebar.friends') }}
                </p>
                <div v-if="friends.length === 0" class="text-xs text-app-muted italic">
                    {{ t('sidebar.no_friends') }}
                </div>
                <div v-else class="space-y-2">
                    <div
                        v-for="friend in friends"
                        :key="friend.id"
                        class="flex items-center justify-between group"
                    >
                        <div class="flex items-center space-x-2 min-w-0">
                            <div class="w-2 h-2 shrink-0 rounded-full bg-green-500" />
                            <span class="text-xs font-medium text-app-muted group-hover:text-app-text truncate">
                                {{ friend.name }}
                            </span>
                        </div>
                        <button
                            type="button"
                            class="opacity-0 group-hover:opacity-100 text-[10px] text-blue-500 font-bold uppercase transition hover:text-blue-400"
                            @click="startChatWithFriend(friend.id)"
                        >
                            {{ t('sidebar.message_friend') }}
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <div class="p-4 bg-app-bg border-t border-app-border flex items-center justify-between shadow-lg">
            <div class="flex items-center space-x-3 min-w-0">
                <div class="w-8 h-8 shrink-0 bg-blue-600 rounded-full flex items-center justify-center text-[10px] font-bold text-white shadow-md">
                    {{ user.name.substring(0, 2).toUpperCase() }}
                </div>
                <div class="leading-tight min-w-0">
                    <p class="text-xs font-bold text-app-text truncate">{{ user.name }}</p>
                    <p class="text-[9px] text-green-500 font-bold uppercase tracking-widest">
                        {{ t('sidebar.online') }}
                    </p>
                </div>
            </div>
            <Link
                :href="route('profile.edit')"
                class="p-2 hover:bg-app-sidebar rounded-lg text-app-muted hover:text-app-text transition"
                :title="t('settings.title')"
            >
                ⚙
            </Link>
        </div>
    </aside>
</template>
