<template>
    <div ref="element" class="block-minimap" :class="{'is-scrolling': scrolling, 'is-sortable': sortable}" @pointerdown="onPointerDown" @wheel.prevent="onWheel" @mouseleave="context.hovered.value = null">
        <div v-for="block in blocks" :key="block.uuid" class="minimap-block"
             :class="{
                 'is-nested': block.depth > 0, 'is-hovered': context.hovered.value === block.uuid, 'is-flashed': context.flashed.value === block.uuid,
                 'is-disabled': block.node?.enable === false, 'is-dragged': context.drag.active && context.drag.node === block.node,
             }"
             :style="{top: px(block.top), height: px(block.height), left: px(block.left), width: px(block.width), '--block-color': block.color}"
             @mouseover.stop="context.hovered.value = block.uuid">
            <span class="minimap-label" :data-minimap-block="block.uuid" :title="block.title">
                {{ block.label }}<span v-if="block.preview" class="minimap-preview">{{ block.preview }}</span>
            </span>
        </div>
        <div v-for="(field, i) in fields" :key="i" class="minimap-field" :class="`is-${field.skeleton}`"
             :style="{top: px(field.top), height: px(field.height), left: px(field.left), width: px(field.width)}"></div>
        <div v-if="dropLine" class="minimap-drop" :style="{top: px(dropLine.top), left: px(dropLine.left), width: px(dropLine.width)}"></div>
        <div class="minimap-viewport" :style="{top: px(viewport.top), height: px(viewport.height)}"></div>
    </div>
</template>

<script lang="ts" setup>
import {computed, ref} from "vue";
import {useBlockListContext} from "../context";
import {walk} from "../tree";
import {BlockNode} from "../types";
import {Minimap} from "../useMinimap";

/** Fields lower than this are left out */
const MIN_FIELD_HEIGHT = 2;

const props = defineProps<{
    minimap: Minimap,
    scroller?: HTMLElement,
    /** Blocks can be moved by dragging their names */
    sortable?: boolean,
}>();

const context = useBlockListContext();
const element = ref<HTMLElement>();
const scrolling = ref(false);
const state = props.minimap.state;

defineExpose({element});

const px = (value: number) => `${Math.round(value * 10) / 10}px`;

const nodes = computed(() => {
    const map = new Map<string, BlockNode>();
    walk(context.root.value, (node) => map.set(node.uuid, node));
    return map;
});

/** Mapped rectangle, null if it is outside of the visible part of the minimap */
function rect(item: {top: number, bottom: number, left: number, right: number})
{
    const top = props.minimap.toMinimap(item.top);
    const height = props.minimap.toMinimap(item.bottom) - top;
    if (top + height < 0 || top > state.height) {
        return null;
    }
    const left = props.minimap.toMinimapX(item.left);
    return {top, height, left, width: props.minimap.toMinimapX(item.right) - left};
}

const blocks = computed(() => state.blocks.flatMap((block) => {
    const mapped = rect(block);
    if (!mapped) {
        return [];
    }
    const node = nodes.value.get(block.uuid);
    const label = node ? context.labelOf(node) : '';
    const preview = node ? context.previewOf(node) : '';
    return [{
        ...mapped, uuid: block.uuid, depth: block.depth, node, label, preview,
        title: preview ? `${label}: ${preview}` : label,
        color: node ? context.typeOf(node)?.color : undefined,
    }];
}));

const fields = computed(() => state.fields.flatMap((field) => {
    const mapped = rect(field);
    return mapped && mapped.height >= MIN_FIELD_HEIGHT ? [{...mapped, skeleton: field.skeleton}] : [];
}));

const dropLine = computed(() => {
    const target = context.drag.target;
    if (!context.drag.active || !target) {
        return null;
    }
    const left = props.minimap.toMinimapX(target.left);
    return {top: props.minimap.toMinimap(target.top), left, width: props.minimap.toMinimapX(target.left + target.width) - left};
});

const viewport = computed(() => {
    const top = props.minimap.toMinimap(state.scrollTop);
    return {top, height: Math.max(8, props.minimap.toMinimap(state.scrollTop + state.clientHeight) - top)};
});

function onPointerDown(event: PointerEvent): void
{
    if (event.button !== 0 || !props.scroller || !element.value) {
        return;
    }

    // The label row of a block: click jumps to the block, dragging moves it if sortable
    const label = (event.target as HTMLElement).closest<HTMLElement>('[data-minimap-block]');
    const node = label && nodes.value.get(label.dataset.minimapBlock);
    if (node) {
        if (props.sortable) {
            context.startDrag(node, event, () => context.reveal(node.uuid));
        } else {
            event.preventDefault();
            context.reveal(node.uuid);
        }
        return;
    }

    // Anywhere else: drag the visible part, a click outside of it jumps there first
    event.preventDefault();
    const scroller = props.scroller;
    const top = element.value.getBoundingClientRect().top;
    const y = event.clientY - top;
    let grab = y - viewport.value.top;
    if (grab < 0 || grab > viewport.value.height) {
        scroller.scrollTop = state.scale.toReal(y + state.offset) - scroller.clientHeight / 2;
        grab = viewport.value.height / 2;
    }

    scrolling.value = true;
    const onMove = (move: PointerEvent) => {
        const sliderTop = move.clientY - top - grab;
        if (state.scale.total <= state.height) {
            scroller.scrollTop = state.scale.toReal(sliderTop);
        } else {
            // The minimap scrolls itself, move in proportion
            const range = Math.max(1, state.height - viewport.value.height);
            scroller.scrollTop = sliderTop / range * (scroller.scrollHeight - scroller.clientHeight);
        }
    };
    const onUp = () => {
        scrolling.value = false;
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
    };
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
}

function onWheel(event: WheelEvent): void
{
    if (props.scroller) {
        props.scroller.scrollTop += event.deltaMode === 1 ? event.deltaY * 16 : event.deltaY;
    }
}
</script>
