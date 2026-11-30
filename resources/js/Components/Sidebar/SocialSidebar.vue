<script setup>
import { Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useTabStore } from '@/Stores/tabStore';
import { useQueueStore } from '@/Stores/queueStore';
import PlayerSearch from './PlayerSearch.vue';

const { t } = useI18n();
const tabStore = useTabStore();
const queueStore = useQueueStore();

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

const isCurrentChat = (id) => route().current('chat.show', { conversation: id });

const openConversation = (conv) => {
    tabStore.addTab(conv);
    router.visit(route('chat.show', conv.id));
};

const logout = () => {
    tabStore.reset();
    queueStore.resetForUser(null);
    router.post(route('logout'));
};
</script>

<template>
    <aside class="w-72 shrink-0 bg-app-sidebar border-l border-app-border flex flex-col">
        <div class="flex-1 p-4 space-y-5 overflow-y-auto no-scrollbar">
            <PlayerSearch />

            <section v-if="pendingRequests.length > 0">
                <p class="text-[10px] text-amber-500 uppercase font-black mb-2 tracking-widest">
                    {{ t('sidebar.requests') }}
                </p>
                <div class="space-y-2">
                    <div
                        v-for="req in pendingRequests"
                        :key="req.id"
                        class="p-2.5 bg-app-surface rounded-xl border border-amber-500/30 flex justify-between items-center gap-2"
                    >
                        <span class="text-xs font-bold text-app-text truncate">{{ req.user?.name }}</span>
                        <div class="flex items-center gap-1 shrink-0">
                            <button
                                type="button"
                                class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-emerald-600 text-white hover:bg-emerald-500 transition"
                                :title="t('common.confirm')"
                                @click="acceptFriend(req.id)"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path
                                        fill-rule="evenodd"
                                        d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-red-600/15 text-red-500 hover:bg-red-600 hover:text-white transition"
                                :title="t('common.cancel')"
                                @click="declineFriend(req.id)"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path
                                        d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Dedicated Report Tickets Section -->
            <section v-if="reportChats.length > 0" class="pb-4 border-b border-app-border">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-[10px] text-amber-500 uppercase font-black tracking-widest">
                        {{ t('sidebar.report_chats') }}
                    </p>
                    <span class="text-[10px] font-black px-1.5 py-0.5 rounded-md bg-amber-500/15 text-amber-500">
                        {{ reportChats.length }}
                    </span>
                </div>
                <div class="space-y-1.5">
                    <div
                        v-for="rc in reportChats"
                        :key="rc.id"
                        :class="[
                            'p-2.5 rounded-xl border cursor-pointer transition flex justify-between items-center gap-2',
                            isCurrentChat(rc.id)
                                ? 'bg-amber-500/20 border-amber-500/60'
                                : rc.report_status === 'pending'
                                  ? 'bg-amber-500/10 border-amber-500/35 hover:bg-amber-500/15'
                                  : 'bg-app-surface/70 border-app-border hover:bg-app-surface opacity-80',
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
                            class="w-2.5 h-2.5 shrink-0 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,0.9)]"
                        />
                    </div>
                </div>
            </section>

            <!-- Active Match -->
            <section v-if="activeLobby">
                <p class="text-[10px] text-indigo-400 uppercase font-black mb-2 tracking-widest">
                    {{ t('sidebar.active_match') }}
                </p>
                <div
                    :class="[
                        'p-3 rounded-xl border cursor-pointer transition flex justify-between items-center gap-2 group',
                        isCurrentChat(activeLobby.id)
                            ? 'bg-indigo-600/20 border-indigo-500'
                            : 'bg-indigo-600/10 border-indigo-500/40 hover:bg-indigo-600/15',
                    ]"
                    @click="openConversation(activeLobby)"
                >
                    <div class="min-w-0">
                        <p class="text-xs font-black text-app-text group-hover:text-indigo-400 truncate">
                            {{ activeLobby.game_name }}
                        </p>
                        <p class="text-[10px] text-indigo-400 font-bold uppercase mt-0.5">{{ t('chat.lobby') }}</p>
                    </div>
                    <span
                        v-if="activeLobby.has_unread"
                        class="w-2.5 h-2.5 shrink-0 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,0.9)]"
                    />
                </div>
            </section>

            <!-- Recent Conversations -->
            <section>
                <p class="text-[10px] text-app-muted uppercase font-black mb-2 tracking-widest">
                    {{ t('sidebar.recent') }}
                </p>
                <div v-if="conversations.length === 0" class="text-xs text-app-muted italic px-1">
                    {{ t('sidebar.no_conversations') }}
                </div>
                <div v-else class="space-y-1">
                    <template v-for="conv in conversations" :key="conv.id">
                        <div
                            v-if="!activeLobby || conv.id !== activeLobby.id"
                            :class="[
                                'px-2.5 py-2 rounded-xl cursor-pointer flex justify-between items-center gap-2 transition group border',
                                isCurrentChat(conv.id)
                                    ? 'bg-app-surface border-app-border text-app-text font-semibold'
                                    : 'border-transparent text-app-muted hover:bg-app-surface/70 hover:text-app-text',
                            ]"
                            @click="openConversation(conv)"
                        >
                            <div class="flex items-center gap-2 min-w-0">
                                <svg
                                    v-if="conv.type === 'group'"
                                    class="w-3.5 h-3.5 shrink-0 opacity-60"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                    <circle cx="9" cy="7" r="4" />
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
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
                                <span class="text-xs truncate">
                                    {{ conv.game_name || t('chat.group_chat') }}
                                </span>
                            </div>
                            <span
                                v-if="conv.has_unread"
                                class="w-2.5 h-2.5 shrink-0 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,0.9)]"
                            />
                        </div>
                    </template>
                </div>
            </section>

            <!-- Friends -->
            <section>
                <p class="text-[10px] text-app-muted uppercase font-black mb-2 tracking-widest">
                    {{ t('sidebar.friends') }}
                </p>
                <div v-if="friends.length === 0" class="text-xs text-app-muted italic px-1">
                    {{ t('sidebar.no_friends') }}
                </div>
                <div v-else class="space-y-1">
                    <div
                        v-for="friend in friends"
                        :key="friend.id"
                        class="px-2.5 py-1.5 rounded-xl hover:bg-app-surface/70 flex items-center justify-between gap-2 group transition"
                    >
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 shrink-0 rounded-full bg-emerald-500" />
                            <span class="text-xs font-medium text-app-muted group-hover:text-app-text truncate">
                                {{ friend.name }}
                            </span>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-app-muted opacity-60 group-hover:opacity-100 hover:bg-blue-600/15 hover:text-blue-500 transition"
                            :title="t('sidebar.message_friend')"
                            @click="startChatWithFriend(friend.id)"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <!-- User Footer -->
        <div class="p-3.5 bg-app-surface border-t border-app-border flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 shrink-0 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center text-xs font-black text-white shadow">
                    {{ user.name.substring(0, 2).toUpperCase() }}
                </div>
                <div class="leading-tight min-w-0">
                    <p class="text-xs font-bold text-app-text truncate">{{ user.name }}</p>
                    <p class="text-[10px] text-emerald-500 font-bold uppercase tracking-wider flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" />
                        {{ t('sidebar.online') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <Link
                    :href="route('profile.edit')"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-app-muted hover:bg-app-bg hover:text-app-text transition"
                    :title="t('settings.title')"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="3" />
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z" />
                    </svg>
                </Link>

                <button
                    type="button"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-app-muted hover:bg-red-500/15 hover:text-red-500 transition"
                    :title="t('settings.logout')"
                    @click="logout"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                </button>
            </div>
        </div>
    </aside>
</template>
