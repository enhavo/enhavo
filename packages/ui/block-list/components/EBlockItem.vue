<template>
    <div ref="root" class="block-item" :data-block-uuid="node.uuid" :style="{'--block-color': type?.color}"
         :class="{
             'is-collapsed': collapsed, 'is-disabled': node.enable === false, 'is-unknown': !type,
             'is-hovered': context.hovered.value === node.uuid, 'is-flashed': context.flashed.value === node.uuid,
             'is-dragged': context.drag.active && context.drag.node === node,
         }"
         @mouseover.stop="context.hovered.value = node.uuid" @mouseleave="onLeave">
        <div class="block-header">
            <span class="block-handle" :title="messages.drag" @pointerdown="context.startDrag(node, $event)"><e-block-icon name="drag" /></span>
            <button type="button" class="block-title" :aria-expanded="!collapsed" :title="collapsed ? messages.expand : messages.collapse" @click="context.toggleCollapse(node)">
                <e-block-icon name="chevron" class="block-chevron" />
                <span class="block-label">{{ type ? type.label : `${messages.unknownType}: ${node.name}` }}</span>
                <span v-if="preview" class="block-preview">{{ preview }}</span>
            </button>
            <div class="block-actions">
                <button type="button" class="block-action" :title="node.enable === false ? messages.show : messages.hide" :aria-label="node.enable === false ? messages.show : messages.hide" :aria-pressed="node.enable === false" @click="context.toggleEnable(node)">
                    <e-block-icon :name="node.enable === false ? 'visibilityOff' : 'visibility'" />
                </button>
                <button type="button" class="block-action" :title="messages.moveUp" :aria-label="messages.moveUp" :disabled="index === 0" @click="context.moveBy(node, -1)"><e-block-icon name="up" /></button>
                <button type="button" class="block-action" :title="messages.moveDown" :aria-label="messages.moveDown" :disabled="index === list.children.length - 1" @click="context.moveBy(node, 1)"><e-block-icon name="down" /></button>
                <button type="button" class="block-action" :title="messages.duplicate" :aria-label="messages.duplicate" @click="context.duplicate(node)"><e-block-icon name="copy" /></button>
                <button type="button" class="block-action is-delete" :class="{'is-confirm': confirming}" :title="confirming ? messages.confirmDelete : messages.delete" :aria-label="confirming ? messages.confirmDelete : messages.delete" @click="onDelete" @blur="confirming = false">
                    <e-block-icon name="close" />
                    <span v-if="confirming" class="block-confirm">{{ messages.confirmDelete }}</span>
                </button>
            </div>
        </div>
        <div v-if="!collapsed && type" class="block-body">
            <div v-for="field in type.fields" :key="field.name" class="block-field" :class="`is-${field.type}`"
                 :style="{flexBasis: `calc(${(field.width ?? 1) * 100}% - ${GAP - (field.width ?? 1) * GAP}px)`}"
                 :data-block-skeleton="fieldTypes[field.type]?.skeleton ?? 'line'">
                <label v-if="field.label && !fieldTypes[field.type]?.ownLabel" class="block-field-label" :for="fieldId(field)">{{ field.label }}</label>
                <component v-if="fieldTypes[field.type]" :is="fieldTypes[field.type].component"
                           :field="field" :node="node" :id="fieldId(field)" :model-value="node.block?.[field.name]"
                           @update:model-value="update(field, $event)" />
                <div v-else class="block-field-unknown">{{ field.type }}?</div>
            </div>
        </div>
    </div>
</template>

<script lang="ts" setup>
import {computed, nextTick, onBeforeUnmount, onMounted, ref} from "vue";
import {useBlockListContext} from "../context";
import {BlockField, BlockNode} from "../types";
import EBlockIcon from "./EBlockIcon.vue";

/** Gap between fields in a row, must match the stylesheet */
const GAP = 12;
const CONFIRM_TIMEOUT = 3000;

const props = defineProps<{
    node: BlockNode,
    list: BlockNode,
    index: number,
}>();

const context = useBlockListContext();
const messages = context.messages;
const fieldTypes = context.fieldTypes;
const root = ref<HTMLElement>();
const confirming = ref(false);
let confirmTimer = 0;

const type = computed(() => context.typeOf(props.node));
const preview = computed(() => context.previewOf(props.node));
const collapsed = computed(() => context.collapsed.has(props.node.uuid));

function fieldId(field: BlockField): string
{
    return `block-${props.node.uuid}-${field.name}`;
}

function update(field: BlockField, value: any): void
{
    if (!props.node.block) {
        props.node.block = {};
    }
    props.node.block[field.name] = value;
    context.change();
}

function onLeave(): void
{
    if (context.hovered.value === props.node.uuid) {
        context.hovered.value = null;
    }
}

/** First click arms the button, the second deletes */
function onDelete(): void
{
    if (confirming.value) {
        window.clearTimeout(confirmTimer);
        context.remove(props.node);
        return;
    }
    confirming.value = true;
    confirmTimer = window.setTimeout(() => confirming.value = false, CONFIRM_TIMEOUT);
}

onMounted(() => {
    if (context.focusRequest.value !== props.node.uuid) {
        return;
    }
    context.focusRequest.value = null;
    nextTick(() => root.value?.querySelector<HTMLElement>(':scope > .block-body input:not([type=radio]):not([type=checkbox]):not([type=file]), :scope > .block-body textarea, :scope > .block-body [contenteditable]')?.focus({preventScroll: true}));
});

onBeforeUnmount(() => window.clearTimeout(confirmTimer));
</script>
