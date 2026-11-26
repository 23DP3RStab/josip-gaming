import { defineStore } from 'pinia';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { useTabStore } from './tabStore';

export const useQueueStore = defineStore('queue', {
    state: () => ({
        isInQueue: false,
        startedAtMs: null,
        timeElapsed: 0,
        tickInterval: null,
        pollInterval: null,
        isChecking: false,
    }),
    actions: {
        syncFromServer(activeQueue) {
            if (activeQueue) {
                const serverStart = activeQueue.created_at
                    ? new Date(activeQueue.created_at).getTime()
                    : Date.now();

                if (!this.isInQueue) {
                    this.startQueue(serverStart);
                } else {
                    this.startedAtMs = serverStart;
                }
            } else if (this.isInQueue) {
                this.stopQueue();
            }
        },
        startQueue(startedAtMs = Date.now()) {
            this.clearTimers();
            this.isInQueue = true;
            this.startedAtMs = startedAtMs;
            this.updateElapsed();

            this.tickInterval = setInterval(() => {
                this.updateElapsed();
            }, 1000);

            this.pollInterval = setInterval(() => {
                if (!document.hidden) {
                    this.checkStatus();
                }
            }, 2500);
        },
        updateElapsed() {
            if (!this.startedAtMs) {
                this.timeElapsed = 0;
                return;
            }
            this.timeElapsed = Math.max(0, Math.floor((Date.now() - this.startedAtMs) / 1000));
        },
        async checkStatus() {
            if (this.isChecking || !this.isInQueue) return;
            this.isChecking = true;

            try {
                const { data } = await axios.get(route('queue.status'));
                if (data.matched && data.lobby_id) {
                    this.stopQueue();

                    const tabStore = useTabStore();
                    tabStore.addTab({
                        id: data.lobby_id,
                        game_name: data.game_name,
                        type: 'lobby',
                    });

                    router.visit(route('chat.show', data.lobby_id));
                } else if (!data.in_queue) {
                    this.stopQueue();
                }
            } catch (error) {
                console.error('Queue status check failed', error);
            } finally {
                this.isChecking = false;
            }
        },
        stopQueue() {
            this.isInQueue = false;
            this.startedAtMs = null;
            this.timeElapsed = 0;
            this.clearTimers();
        },
        clearTimers() {
            if (this.tickInterval !== null) {
                clearInterval(this.tickInterval);
                this.tickInterval = null;
            }
            if (this.pollInterval !== null) {
                clearInterval(this.pollInterval);
                this.pollInterval = null;
            }
        },
        formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        },
    },
});
