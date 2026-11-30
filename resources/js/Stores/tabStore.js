import { defineStore } from 'pinia';

const STORAGE_PREFIX = 'jg_open_tabs_user_';

export const useTabStore = defineStore('tabs', {
    state: () => ({
        ownerUserId: null,
        openTabs: [],
    }),
    actions: {
        initForUser(userId) {
            if (!userId) {
                this.ownerUserId = null;
                this.openTabs = [];
                return;
            }

            if (this.ownerUserId === userId) {
                return;
            }

            this.ownerUserId = userId;
            this.openTabs = this.loadFromStorage(userId);
        },
        loadFromStorage(userId) {
            try {
                const raw = sessionStorage.getItem(`${STORAGE_PREFIX}${userId}`);
                if (!raw) return [];
                const parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? parsed : [];
            } catch {
                return [];
            }
        },
        persist() {
            if (!this.ownerUserId) return;
            try {
                sessionStorage.setItem(
                    `${STORAGE_PREFIX}${this.ownerUserId}`,
                    JSON.stringify(this.openTabs),
                );
            } catch {
                // Ignore storage quota errors
            }
        },
        addTab(conversation) {
            if (!conversation?.id) return;

            const tabName = conversation.game_name || 'Private Chat';
            const reportId = conversation.report_id ?? conversation.report?.id ?? null;
            const hasUnread = Boolean(conversation.has_unread);
            const existing = this.openTabs.find((t) => t.id === conversation.id);

            if (existing) {
                existing.name = tabName;
                existing.type = conversation.type;
                existing.reportId = reportId ?? existing.reportId ?? null;
                existing.hasUnread = hasUnread;
                this.persist();
                return;
            }

            this.openTabs.push({
                id: conversation.id,
                name: tabName,
                type: conversation.type,
                reportId,
                hasUnread,
            });
            this.persist();
        },
        reconcileWithServer(conversations = [], reportChats = [], currentConversation = null) {
            const validMap = new Map();

            for (const conv of conversations) {
                validMap.set(conv.id, {
                    name: conv.game_name || 'Group Chat',
                    type: conv.type,
                    reportId: null,
                    hasUnread: Boolean(conv.has_unread),
                });
            }

            for (const rc of reportChats) {
                validMap.set(rc.id, {
                    name: rc.game_name || `Report #${rc.report_id}`,
                    type: 'report',
                    reportId: rc.report_id ?? null,
                    hasUnread: Boolean(rc.has_unread),
                });
            }

            // Preserve the currently open conversation (e.g. an admin inspecting a resolved report transcript)
            if (currentConversation?.id && !validMap.has(currentConversation.id)) {
                validMap.set(currentConversation.id, {
                    name: currentConversation.game_name || 'Chat',
                    type: currentConversation.type,
                    reportId: currentConversation.report?.id ?? null,
                    hasUnread: false,
                });
            }

            let changed = false;
            const kept = [];

            for (const tab of this.openTabs) {
                const fresh = validMap.get(tab.id);
                if (!fresh) {
                    changed = true;
                    continue;
                }

                const isCurrent = currentConversation?.id === tab.id;
                const nextUnread = isCurrent ? false : fresh.hasUnread;

                if (
                    tab.name !== fresh.name ||
                    tab.type !== fresh.type ||
                    tab.reportId !== fresh.reportId ||
                    tab.hasUnread !== nextUnread
                ) {
                    changed = true;
                }

                kept.push({
                    ...tab,
                    name: fresh.name,
                    type: fresh.type,
                    reportId: fresh.reportId,
                    hasUnread: nextUnread,
                });
            }

            if (changed) {
                this.openTabs = kept;
                this.persist();
            }
        },
        updateTabName(id, name) {
            const tab = this.openTabs.find((t) => t.id === id);
            if (tab && tab.name !== name) {
                tab.name = name;
                this.persist();
            }
        },
        clearUnread(id) {
            const tab = this.openTabs.find((t) => t.id === id);
            if (tab && tab.hasUnread) {
                tab.hasUnread = false;
                this.persist();
            }
        },
        removeTab(id) {
            const index = this.openTabs.findIndex((t) => t.id === id);
            if (index === -1) return null;

            this.openTabs.splice(index, 1);
            this.persist();

            if (this.openTabs.length === 0) return null;

            return this.openTabs[index] || this.openTabs[index - 1];
        },
        reset() {
            this.ownerUserId = null;
            this.openTabs = [];
        },
    },
});
