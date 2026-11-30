import { ref } from 'vue';

const clientToast = ref(null);
let dismissTimer = null;

export function useToast() {
    const showToast = (message, type = 'success', durationMs = 4000) => {
        if (dismissTimer) clearTimeout(dismissTimer);
        clientToast.value = {
            id: Date.now(),
            message,
            type,
        };
        dismissTimer = setTimeout(() => {
            clientToast.value = null;
        }, durationMs);
    };

    const clearToast = () => {
        if (dismissTimer) clearTimeout(dismissTimer);
        clientToast.value = null;
    };

    return {
        clientToast,
        showToast,
        clearToast,
    };
}
