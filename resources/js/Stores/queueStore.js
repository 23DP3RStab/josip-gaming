import { defineStore } from 'pinia';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { useTabStore } from './tabStore';
import { useToast } from '@/Composables/useToast';

export const useQueueStore = defineStore('queue', {
    state: () => ({
        ownerUserId: null,
        isInQueue: false,
        startedAtMs: null,
        timeElapsed: 0,
        tickInterval: null,
        pollInterval: null,
        isChecking: false,
        redirectingLobbyId: null,
    }),
    actions: {
        resetForUser(userId) {
            if (this.ownerUserId === userId) return;
            this.stopQueue();
            this.ownerUserId = userId ?? null;
            this.redirectingLobbyId = null;
        },
        syncFromServer(userId, activeQueue, activeLobby = null) {
            this.resetForUser(userId);

            if (!userId) return;

            // Detect match formed while this user was actively searching (avoids auth-reload race)
            if (this.isInQueue && !activeQueue && activeLobby?.id) {
                this.handleMatchFound(activeLobby.id, activeLobby.game_name);
                return;
            }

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
            this.redirectingLobbyId = null;
            this.startedAtMs = startedAtMs;
            this.updateElapsed();

            this.tickInterval = setInterval(() => {
                this.updateElapsed();
            }, 1000);

            this.pollInterval = setInterval(() => {
                if (!document.hidden) {
                    this.checkStatus();
                }
            }, 1000);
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
                    this.handleMatchFound(data.lobby_id, data.game_name);
                } else if (!data.in_queue) {
                    this.stopQueue();
                }
            } catch (error) {
                console.error('Queue status check failed', error);
            } finally {
                this.isChecking = false;
            }
        },
        handleMatchFound(lobbyId, gameName, toastMessage = null) {
            if (!lobbyId || this.redirectingLobbyId === lobbyId) return;

            this.redirectingLobbyId = lobbyId;
            this.stopQueue();

            const tabStore = useTabStore();
            tabStore.addTab({
                id: lobbyId,
                game_name: gameName,
                type: 'lobby',
            });

            const { showToast } = useToast();
            showToast(toastMessage || `Match found! Joining ${gameName || 'lobby'}...`, 'info');

            if (!route().current('chat.show', { conversation: lobbyId })) {
                router.visit(route('chat.show', lobbyId));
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
