<template>
    <div class="block-node-list" :class="{'is-empty': list.children.length === 0, 'is-root': list.type === 'root'}" :data-block-list="list.uuid">
        <div class="block-list-items">
            <template v-for="(child, index) in list.children" :key="child.uuid">
                <e-block-add v-if="index > 0" :list="list" :index="index" variant="between" />
                <e-block-item :node="child" :list="list" :index="index" />
            </template>
        </div>
        <e-block-add :list="list" :index="list.children.length" :variant="list.children.length === 0 ? 'empty' : 'end'" />
    </div>
</template>

<script lang="ts" setup>
import {BlockNode} from "../types";
import EBlockAdd from "./EBlockAdd.vue";
import EBlockItem from "./EBlockItem.vue";

defineProps<{
    list: BlockNode,
}>();
</script>
