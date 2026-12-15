<template>
    <div class="e-block-list" :class="{'has-minimap': minimap}" :style="{height}">
        <div class="block-list-toolbar">
            <span class="block-list-count">{{ context.messages.value.blocks(count) }}</span>
            <button type="button" class="block-list-tool" @click="context.setAllCollapsed(true)"><e-block-icon name="unfoldLess" />{{ context.messages.value.collapseAll }}</button>
            <button type="button" class="block-list-tool" @click="context.setAllCollapsed(false)"><e-block-icon name="unfoldMore" />{{ context.messages.value.expandAll }}</button>
            <span class="block-list-separator"></span>
            <button type="button" class="block-list-tool block-list-toggle" :class="{'is-active': minimap}" :aria-pressed="minimap" @click="minimap = !minimap"><e-block-icon name="minimap" />{{ context.messages.value.minimap }}</button>
            <button type="button" class="block-list-tool block-list-toggle" :class="{'is-active': minimap && minimapSortable}" :aria-pressed="minimap && minimapSortable" :disabled="!minimap" @click="minimapSortable = !minimapSortable"><e-block-icon name="drag" />{{ context.messages.value.minimapSortable }}</button>
        </div>
        <div class="block-list-main">
            <div ref="scroller" class="block-list-scroller">
                <div class="block-list-content">
                    <e-block-node-list :list="root" />
                </div>
                <div v-if="context.drag.active && context.drag.target" class="block-list-drop"
                     :style="{top: `${context.drag.target.top}px`, left: `${context.drag.target.left}px`, width: `${context.drag.target.width}px`}"></div>
            </div>
            <e-block-minimap v-if="minimap" ref="minimapComponent" :minimap="minimapState" :scroller="scroller" :sortable="minimapSortable" :style="{width: `${minimapWidth}px`}" />
        </div>
        <div v-if="context.drag.active && context.drag.node" class="block-list-ghost" :style="{left: `${context.drag.x + 14}px`, top: `${context.drag.y + 10}px`, '--block-color': context.typeOf(context.drag.node)?.color}">
            <e-block-icon name="drag" />{{ context.labelOf(context.drag.node) }}
        </div>
    </div>
</template>

<script lang="ts" setup>
import {computed, isReactive, onMounted, provide, reactive, ref} from "vue";
import {BLOCK_LIST_KEY, createBlockListContext} from "../context";
import {defaultFieldTypes} from "../fields";
import {countBlocks, createRoot} from "../tree";
import {BlockAddMenu, BlockFieldType, BlockListMessages, BlockNode, BlockType} from "../types";
import {useBlockDrag} from "../useBlockDrag";
import {useMinimap} from "../useMinimap";
import EBlockIcon from "./EBlockIcon.vue";
import EBlockMinimap from "./EBlockMinimap.vue";
import EBlockNodeList from "./EBlockNodeList.vue";

const props = withDefaults(defineProps<{
    /** Root node, changed in place */
    modelValue?: BlockNode | null,
    blockTypes: BlockType[],
    /** Added to the default field types */
    fieldTypes?: Record<string, BlockFieldType>,
    /** Allowed types on the top level, default all */
    rootTypes?: string[],
    messages?: Partial<BlockListMessages>,
    /** How the menu for adding a block shows the types */
    addMenu?: BlockAddMenu,
    minimapWidth?: number,
    /** The list scrolls inside of this height */
    height?: string,
}>(), {
    fieldTypes: () => ({}),
    messages: () => ({}),
    addMenu: 'list',
    minimapWidth: 150,
    height: '600px',
});

/** Toggled in the toolbar, use v-model:minimap to keep it */
const minimap = defineModel<boolean>('minimap', {default: true});
/** Blocks can be moved by dragging their names in the minimap, toggled in the toolbar */
const minimapSortable = defineModel<boolean>('minimapSortable', {default: true});

const emit = defineEmits<{
    (event: 'update:modelValue', value: BlockNode): void,
    (event: 'change', value: BlockNode): void,
}>();

const ownRoot = reactive(createRoot());
// Changes in place need a reactive tree
const root = computed<BlockNode>(() => {
    if (!props.modelValue) {
        return ownRoot;
    }
    return isReactive(props.modelValue) ? props.modelValue : reactive(props.modelValue);
});

const context = createBlockListContext({
    root: () => root.value,
    types: () => props.blockTypes,
    fieldTypes: () => ({...defaultFieldTypes, ...props.fieldTypes}),
    rootTypes: () => props.rootTypes,
    messages: () => props.messages,
    addMenu: () => props.addMenu,
    onChange: () => {
        emit('update:modelValue', root.value);
        emit('change', root.value);
    },
});
provide(BLOCK_LIST_KEY, context);

const count = computed(() => countBlocks(root.value));
const scroller = ref<HTMLElement>();
const minimapComponent = ref<InstanceType<typeof EBlockMinimap>>();
const minimapElement = computed(() => minimapComponent.value?.element);
const minimapState = useMinimap(scroller, minimapElement, () => minimap.value);
context.startDrag = useBlockDrag(context, scroller, minimapState).startDrag;

const MARGIN = 12;

context.scrollToBlock = (uuid, align) => {
    const element = scroller.value;
    const block = element?.querySelector<HTMLElement>(`[data-block-uuid="${uuid}"]`);
    if (!element || !block) {
        return;
    }
    const top = block.getBoundingClientRect().top - element.getBoundingClientRect().top + element.scrollTop;
    const bottom = top + block.offsetHeight;
    let target = top - MARGIN;
    if (align === 'nearest') {
        if (top >= element.scrollTop && bottom <= element.scrollTop + element.clientHeight) {
            return;
        }
        // Show the end of a block below, unless it is taller than the list
        if (top > element.scrollTop && block.offsetHeight < element.clientHeight - 2 * MARGIN) {
            target = bottom - element.clientHeight + MARGIN;
        }
    }
    element.scrollTo({top: target, behavior: 'smooth'});
};

onMounted(() => {
    if (!props.modelValue) {
        emit('update:modelValue', ownRoot);
    }
});

defineExpose({context});
</script>
