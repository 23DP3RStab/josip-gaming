import { defineStore } from 'pinia';

export const useTabStore = defineStore('tabs', {
    state: () => ({
        openTabs: [],
    }),
    actions: {
        addTab(conversation) {
            const existing = this.openTabs.find((t) => t.id === conversation.id);
            const tabName = conversation.game_name || 'Private Chat';

            if (existing) {
                existing.name = tabName;
                existing.type = conversation.type;
                return;
            }

            this.openTabs.push({
                id: conversation.id,
                name: tabName,
                type: conversation.type,
            });
        },
        updateTabName(id, name) {
            const tab = this.openTabs.find((t) => t.id === id);
            if (tab) {
                tab.name = name;
            }
        },
        removeTab(id) {
            const index = this.openTabs.findIndex((t) => t.id === id);
            if (index === -1) return null;

            this.openTabs.splice(index, 1);

            if (this.openTabs.length === 0) return null;

            return this.openTabs[index] || this.openTabs[index - 1];
        },
    },
});
