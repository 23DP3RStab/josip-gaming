<script setup>
import { watch, ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useToast } from '@/Composables/useToast';

const page = usePage();
const { clientToast, clearToast } = useToast();

const serverVisible = ref(false);
let hideTimer = null;

const flash = computed(() => page.props.flash || {});
const serverMessage = computed(() => flash.value.error || flash.value.success || flash.value.status || '');
const serverType = computed(() => (flash.value.error ? 'error' : 'success'));
const isDnd = computed(() => page.props.auth?.user?.status === 'dnd');

const activeToast = computed(() => {
    const candidate = clientToast.value
        ? clientToast.value
        : serverVisible.value && serverMessage.value
          ? { message: serverMessage.value, type: serverType.value }
          : null;

    if (!candidate) return null;
    if (isDnd.value && candidate.type !== 'error') return null;
    return candidate;
});

watch(
    serverMessage,
    (val) => {
        if (hideTimer) clearTimeout(hideTimer);
        if (!val) {
            serverVisible.value = false;
            return;
        }
        serverVisible.value = true;
        hideTimer = setTimeout(() => {
            serverVisible.value = false;
        }, 4000);
    },
    { immediate: true },
);

const dismiss = () => {
    serverVisible.value = false;
    clearToast();
};
</script>

<template>
    <Transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0 translate-y-2 scale-95"
        enter-to-class="opacity-100 translate-y-0 scale-100"
        leave-active-class="transition ease-in duration-150"
        leave-from-class="opacity-100 translate-y-0 scale-100"
        leave-to-class="opacity-0 translate-y-2 scale-95"
    >
        <div
            v-if="activeToast"
            :class="[
                'fixed bottom-5 right-5 z-50 flex items-center gap-2.5 rounded-xl border px-4 py-3 text-xs font-bold shadow-2xl backdrop-blur',
                activeToast.type === 'error'
                    ? 'border-red-500/40 bg-red-600 text-white'
                    : activeToast.type === 'info'
                      ? 'border-blue-500/40 bg-blue-600 text-white'
                      : 'border-emerald-500/40 bg-emerald-600 text-white',
            ]"
        >
            <svg
                v-if="activeToast.type === 'error'"
                class="w-4 h-4 shrink-0"
                viewBox="0 0 20 20"
                fill="currentColor"
            >
                <path
                    fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z"
                    clip-rule="evenodd"
                />
            </svg>
            <svg
                v-else
                class="w-4 h-4 shrink-0"
                viewBox="0 0 20 20"
                fill="currentColor"
            >
                <path
                    fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
                    clip-rule="evenodd"
                />
            </svg>

            <span>{{ activeToast.message }}</span>

            <button
                type="button"
                class="ml-1 inline-flex items-center justify-center w-5 h-5 rounded-md hover:bg-white/20 transition"
                aria-label="Close"
                @click="dismiss"
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
                    <path
                        d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"
                    />
                </svg>
            </button>
        </div>
    </Transition>
</template>
