<template>
    <div class="e-top-bar">
        <a href="/" class="brand">enhavo</a>
        <button class="e-button is-neutral" type="button" title="Toggle sidebar" @click="$emit('toggleMenu')">☰</button>
        <button class="e-button is-neutral" type="button" title="Toggle Preview" @click="$emit('togglePreview')">(Test) Toggle Preview</button>
        <div class="e-segmented-control">
            <button class="control" type="button" title="Admin">▦</button>
            <button class="control is-active" type="button" title="Chat">✦</button>
        </div>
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