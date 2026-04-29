import { defineStore } from 'pinia';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { useTabStore } from './tabStore';

export const useQueueStore = defineStore('queue', {
    state: () => ({
        isInQueue: false,
        timeElapsed: 0,
        timerInterval: null,
    }),
    actions: {
        startQueue() {
            this.isInQueue = true;
            this.timeElapsed = 0;
            this.timerInterval = setInterval(() => {
                this.timeElapsed++;
                this.checkStatus();
            }, 1000);
        },
        async checkStatus() {
            try {
                const response = await axios.get(route('queue.status'));
                if (response.data.matched) {
                    this.stopQueue();

                    const tabStore = useTabStore();

                    tabStore.addTab({
                        id: response.data.lobby_id,
                        game_name: response.data.game_name,
                        type: 'lobby'
                    });

                    router.visit(route('chat.show', response.data.lobby_id));
                }
            } catch (error) {
                console.error("Queue check failed", error);
            }
        },
        stopQueue() {
            this.isInQueue = false;
            clearInterval(this.timerInterval);
            this.timeElapsed = 0;
        },
        formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        }
    }
});
