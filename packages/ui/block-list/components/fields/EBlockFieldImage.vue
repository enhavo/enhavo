<template>
    <div class="block-image" :class="{'has-image': !!modelValue?.url, 'is-over': over, 'is-loading': loading}"
         @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="onDrop">
        <button type="button" class="block-image-preview" :id="id" @click="input?.click()">
            <img v-if="modelValue?.url" :src="modelValue.url" :alt="modelValue.name ?? ''">
            <e-block-icon v-else name="image" />
        </button>
        <div class="block-image-actions">
            <button type="button" class="block-button" @click="input?.click()">{{ modelValue?.url ? messages.replace : messages.upload }}</button>
            <button v-if="modelValue?.url" type="button" class="block-button is-quiet" @click="emit('update:modelValue', null)">{{ messages.remove }}</button>
            <span v-if="modelValue?.name" class="block-image-name">{{ modelValue.name }}</span>
        </div>
        <input ref="input" type="file" accept="image/*" hidden @change="onChange">
    </div>
</template>

<script lang="ts" setup>
import {ref} from "vue";
import {useBlockListContext} from "../../context";
import {BlockField, BlockImage} from "../../types";
import {imageFiles, uploadImage} from "../../upload";
import EBlockIcon from "../EBlockIcon.vue";

const props = defineProps<{
    field: BlockField,
    id: string,
    modelValue?: BlockImage | null,
}>();

const emit = defineEmits<{
    (event: 'update:modelValue', value: BlockImage | null): void,
}>();

const messages = useBlockListContext().messages;
const input = ref<HTMLInputElement>();
const over = ref(false);
const loading = ref(false);

function onChange(): void
{
    const file = input.value?.files?.[0];
    if (file) {
        upload(file);
    }
    input.value.value = '';
}

function onDrop(event: DragEvent): void
{
    over.value = false;
    const file = imageFiles(event.dataTransfer?.files)[0];
    if (file) {
        upload(file);
    }
}

async function upload(file: File): Promise<void>
{
    loading.value = true;
    try {
        emit('update:modelValue', await uploadImage(props.field, file));
    } finally {
        loading.value = false;
    }
}
</script>
