<template>
    <div class="e-user-account">
        <span class="avatar">{{ initials }}</span>
        <span class="name">{{ user }}</span>
        <span class="spacer"></span>
        <button type="button" class="e-button is-neutral" title="More">⋯</button>
    </div>
</template>

<script lang="ts" setup>
import {computed} from "vue";

const props = defineProps<{
    user?: string,
}>();

/** "Manfred Mustermann" → "MM", "Johannes" → "JO" */
const initials = computed(() => {
    const words = (props.user ?? '').trim().split(/\s+/).filter(Boolean);
    if (words.length === 0) {
        return '';
    }
    const letters = words.length > 1
        ? [Array.from(words[0])[0], Array.from(words[words.length - 1])[0]]
        : Array.from(words[0]).slice(0, 2);
    return letters.join('').toUpperCase();
});
</script>