import { onMounted, onUnmounted } from 'vue';

/**
 * Visibility-aware polling composable that pauses on hidden tabs
 * and prevents overlapping async executions.
 */
export function usePolling(callback, intervalMs, options = {}) {
    const { immediate = false, pauseWhenHidden = true } = options;

    let timerId = null;
    let inFlight = false;
    let isStopped = false;

    const tick = async () => {
        if (isStopped || inFlight) return;
        if (pauseWhenHidden && document.hidden) return;

        inFlight = true;
        try {
            await callback();
        } finally {
            inFlight = false;
        }
    };

    const start = () => {
        stop();
        isStopped = false;
        if (immediate) {
            tick();
        }
        timerId = setInterval(tick, intervalMs);
    };

    const stop = () => {
        isStopped = true;
        if (timerId !== null) {
            clearInterval(timerId);
            timerId = null;
        }
    };

    const handleVisibilityChange = () => {
        if (!document.hidden && !isStopped) {
            tick();
        }
    };

    onMounted(() => {
        start();
        if (pauseWhenHidden) {
            document.addEventListener('visibilitychange', handleVisibilityChange);
        }
    });

    onUnmounted(() => {
        stop();
        if (pauseWhenHidden) {
            document.removeEventListener('visibilitychange', handleVisibilityChange);
        }
    });

    return { start, stop, tick };
}
