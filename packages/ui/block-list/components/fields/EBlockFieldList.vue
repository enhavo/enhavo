<template>
    <div class="block-field-list">
        <div v-if="field.label" class="block-field-list-label">{{ field.label }}</div>
        <e-block-node-list :list="list" />
    </div>
</template>

<script lang="ts" setup>
import {computed} from "vue";
import {listOf} from "../../tree";
import {BlockField, BlockNode} from "../../types";
import EBlockNodeList from "../EBlockNodeList.vue";

const props = defineProps<{
    field: BlockField,
    id: string,
    node: BlockNode,
}>();

const list = computed(() => listOf(props.node, props.field.name));
</script>
