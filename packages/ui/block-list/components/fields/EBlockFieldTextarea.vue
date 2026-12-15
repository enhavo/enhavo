<template>
    <textarea class="block-textarea" :id="id" :rows="field.rows ?? 4" :placeholder="field.placeholder" :value="modelValue ?? ''" @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"></textarea>
</template>

<script lang="ts" setup>
import {BlockField} from "../../types";

defineProps<{
    field: BlockField,
    id: string,
    modelValue?: string | null,
}>();

const emit = defineEmits<{
    (event: 'update:modelValue', value: string): void,
}>();
</script>
