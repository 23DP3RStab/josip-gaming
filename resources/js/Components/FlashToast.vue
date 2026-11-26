<script setup>
import { watch, ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const visible = ref(false);
let hideTimer = null;

const flash = computed(() => page.props.flash || {});
const message = computed(() => flash.value.error || flash.value.success || flash.value.status || '');
const isError = computed(() => Boolean(flash.value.error));

watch(
    message,
    (val) => {
        if (hideTimer) clearTimeout(hideTimer);
        if (!val) {
            visible.value = false;
            return;
        }
        visible.value = true;
        hideTimer = setTimeout(() => {
            visible.value = false;
        }, 4000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-active-class="transition ease-out duration-200"
        enter-from-class="opacity-0 translate-y-2"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-150"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 translate-y-2"
    >
        <div
            v-if="visible && message"
            :class="[
                'fixed bottom-5 right-5 z-50 flex items-center gap-3 rounded-xl border px-4 py-3 text-xs font-bold shadow-2xl',
                isError
                    ? 'border-red-500/40 bg-red-600 text-white'
                    : 'border-emerald-500/40 bg-emerald-600 text-white',
            ]"
        >
            <span>{{ message }}</span>
            <button type="button" class="opacity-80 hover:opacity-100" @click="visible = false">
                ×
            </button>
        </div>
    </Transition>
</template>
