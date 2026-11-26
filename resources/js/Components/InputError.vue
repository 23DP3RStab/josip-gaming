<script setup>
defineProps({
    message: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div v-show="message">
        <p class="text-xs font-medium text-red-500">
            {{ message }}
        </p>
    </div>
</template>
