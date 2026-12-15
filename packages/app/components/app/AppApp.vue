<template>
    <main-main v-if="isResolved" />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

// wait until the router resolved the initial location
const isResolved = computed(() => route.matched.length > 0)
</script>
