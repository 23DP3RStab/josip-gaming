import { defineStore } from 'pinia';

export const useTabStore = defineStore('tabs', {
    state: () => ({
        openTabs: [],
    }),
    actions: {
        addTab(conversation) {
            const exists = this.openTabs.find(t => t.id === conversation.id);
            if (!exists) {
                this.openTabs.push({
                    id: conversation.id,
                    name: conversation.game_name || 'Private Chat',
                    type: conversation.type
                });
            }
        },
        removeTab(id) {
            const index = this.openTabs.findIndex(t => t.id === id);
            if (index === -1) return null;

            this.openTabs.splice(index, 1);

            if (this.openTabs.length === 0) return null;

            return this.openTabs[index] || this.openTabs[index - 1];
        }
    }
});
