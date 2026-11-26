import { onUnmounted } from 'vue';

export function useDebounceFn(fn, delay = 300) {
    let timeoutId = null;

    const debounced = (...args) => {
        if (timeoutId !== null) {
            clearTimeout(timeoutId);
        }
        timeoutId = setTimeout(() => {
            timeoutId = null;
            fn(...args);
        }, delay);
    };

    const cancel = () => {
        if (timeoutId !== null) {
            clearTimeout(timeoutId);
            timeoutId = null;
        }
    };

    onUnmounted(cancel);

    return { debounced, cancel };
}
