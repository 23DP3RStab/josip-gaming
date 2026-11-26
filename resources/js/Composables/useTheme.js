import { ref } from 'vue';

const currentTheme = ref('dark');

export function initTheme() {
    const saved = localStorage.getItem('theme') || 'dark';
    currentTheme.value = saved;
    document.documentElement.setAttribute('data-theme', saved);
}

export function useTheme() {
    const setTheme = (theme) => {
        currentTheme.value = theme;
        localStorage.setItem('theme', theme);
        document.documentElement.setAttribute('data-theme', theme);
    };

    const toggleTheme = () => {
        setTheme(currentTheme.value === 'dark' ? 'light' : 'dark');
    };

    return {
        theme: currentTheme,
        setTheme,
        toggleTheme,
    };
}
