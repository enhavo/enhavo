<template>
    <div class="e-top-bar">
        <div class="brand">enhavo</div>
        <button type="button" title="Toggle sidebar" @click="$emit('toggleMenu')">☰</button>
        <span class="switch">
                <button type="button" title="Admin">▦</button>
                <button type="button" class="is-active" title="Chat">✦</button>
            </span>
        <strong class="title">{{ title }}</strong>
        <span class="spacer"></span>
        <button type="button">DE ▾</button>
        <button type="button" title="Dark mode">☾</button>
    </div>
</template>

<script lang="ts" setup>
defineProps<{
    /** Label of the active chat */
    title?: string,
}>();

defineEmits<{
    (event: 'toggleMenu'): void,
}>();
</script>