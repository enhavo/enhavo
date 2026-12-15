<template>
    <div class="block-gallery" :class="{'is-over': over}" @dragover="onDragOver" @dragleave="onDragLeave" @drop.prevent="onDrop">
        <ul ref="list" class="block-gallery-items">
            <li v-for="(image, index) in images" :key="index" class="block-gallery-item" tabindex="0" draggable="true"
                :class="{'is-dragged': dragIndex === index, 'is-before': marker === index, 'is-after': marker === images.length && index === images.length - 1}"
                :aria-label="image.name ?? `${index + 1}`" :title="messages.sortImages"
                @dragstart="onDragStart(index, $event)" @dragend="onDragEnd" @keydown="onKeydown(index, $event)">
                <img :src="image.url" :alt="image.name ?? ''" draggable="false">
                <button type="button" class="block-gallery-remove" tabindex="-1" :title="messages.remove" :aria-label="messages.remove" @click="remove(index)">
                    <e-block-icon name="close" />
                </button>
            </li>
            <li v-for="n in pending" :key="`pending-${n}`" class="block-gallery-item is-loading"><e-block-icon name="image" /></li>
            <li v-if="free > 0">
                <button type="button" class="block-gallery-add" :id="id" @click="input?.click()">
                    <e-block-icon name="add" />
                    <span>{{ messages.addImages }}</span>
                </button>
            </li>
        </ul>
        <input ref="input" type="file" accept="image/*" multiple hidden @change="onChange">
    </div>
</template>

<script lang="ts" setup>
import {computed, nextTick, ref} from "vue";
import {useBlockListContext} from "../../context";
import {BlockField, BlockImage} from "../../types";
import {imageFiles, uploadImage} from "../../upload";
import EBlockIcon from "../EBlockIcon.vue";

const props = defineProps<{
    field: BlockField,
    id: string,
    modelValue?: BlockImage[] | null,
}>();

const emit = defineEmits<{
    (event: 'update:modelValue', value: BlockImage[]): void,
}>();

const messages = useBlockListContext().messages;
const list = ref<HTMLElement>();
const input = ref<HTMLInputElement>();
const over = ref(false);
const pending = ref(0);
/** Image that is dragged to another position */
const dragIndex = ref<number | null>(null);
/** Position the dragged image lands on, images.length for the end */
const dropIndex = ref<number | null>(null);

const images = computed(() => props.modelValue ?? []);
/** Where the drop line shows: nowhere if the image would stay in place */
const marker = computed(() => dragIndex.value === null || dropIndex.value === dragIndex.value || dropIndex.value === dragIndex.value + 1 ? null : dropIndex.value);
const free = computed(() => (props.field.max ?? Infinity) - images.value.length - pending.value);

function onChange(): void
{
    add(imageFiles(input.value?.files));
    input.value.value = '';
}

async function add(files: File[]): Promise<void>
{
    files = files.slice(0, Math.max(0, free.value));
    if (files.length === 0) {
        return;
    }
    pending.value += files.length;
    const results = await Promise.allSettled(files.map((file) => uploadImage(props.field, file)));
    pending.value -= files.length;
    const uploaded = results.filter((result) => result.status === 'fulfilled').map((result) => (result as PromiseFulfilledResult<BlockImage>).value);
    // The list may have changed while uploading
    emit('update:modelValue', [...images.value, ...uploaded]);
}

function remove(index: number): void
{
    emit('update:modelValue', images.value.filter((image, i) => i !== index));
}

function move(from: number, to: number): void
{
    // to counts positions before the move, so the image lands in front of the image at to
    const target = to > from ? to - 1 : to;
    if (target === from) {
        return;
    }
    const copy = [...images.value];
    copy.splice(target, 0, ...copy.splice(from, 1));
    emit('update:modelValue', copy);
}

function onKeydown(index: number, event: KeyboardEvent): void
{
    const items = () => Array.from(list.value?.querySelectorAll<HTMLElement>('.block-gallery-item:not(.is-loading)') ?? []);
    if (event.altKey && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
        event.preventDefault();
        const target = index + (event.key === 'ArrowLeft' ? -1 : 1);
        if (target >= 0 && target < images.value.length) {
            move(index, target > index ? target + 1 : target);
            nextTick(() => items()[target]?.focus());
        }
    } else if (event.key === 'Delete' || event.key === 'Backspace') {
        event.preventDefault();
        remove(index);
        nextTick(() => (items()[Math.min(index, images.value.length - 1)] ?? list.value?.querySelector<HTMLElement>('.block-gallery-add'))?.focus());
    }
}

function onDragStart(index: number, event: DragEvent): void
{
    dragIndex.value = index;
    event.dataTransfer.effectAllowed = 'move';
    // Firefox only drags with data
    event.dataTransfer.setData('text/plain', images.value[index].name ?? '');
}

function onDragEnd(): void
{
    dragIndex.value = null;
    dropIndex.value = null;
}

function onDragOver(event: DragEvent): void
{
    if (dragIndex.value !== null) {
        event.preventDefault();
        dropIndex.value = dropIndexAt(event);
    } else if (event.dataTransfer?.types.includes('Files') && free.value > 0) {
        event.preventDefault();
        over.value = true;
    }
}

function onDragLeave(event: DragEvent): void
{
    if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node)) {
        over.value = false;
        dropIndex.value = null;
    }
}

function onDrop(event: DragEvent): void
{
    over.value = false;
    if (dragIndex.value !== null) {
        if (dropIndex.value !== null) {
            move(dragIndex.value, dropIndex.value);
        }
        onDragEnd();
    } else {
        add(imageFiles(event.dataTransfer?.files));
    }
}

/** The image under the pointer, or the next one if the pointer is on its right half */
function dropIndexAt(event: DragEvent): number
{
    const items = Array.from(list.value?.querySelectorAll<HTMLElement>('.block-gallery-item:not(.is-loading)') ?? []);
    let index = items.length;
    let distance = Infinity;
    items.forEach((item, i) => {
        const rect = item.getBoundingClientRect();
        const dx = Math.max(rect.left - event.clientX, 0, event.clientX - rect.right);
        const dy = Math.max(rect.top - event.clientY, 0, event.clientY - rect.bottom);
        if (dx + dy < distance) {
            distance = dx + dy;
            index = event.clientX > rect.left + rect.width / 2 ? i + 1 : i;
        }
    });
    return index;
}
</script>
