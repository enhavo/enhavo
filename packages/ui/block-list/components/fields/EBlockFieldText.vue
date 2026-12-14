<template>
    <input class="block-input" type="text" :id="id" :placeholder="field.placeholder" :value="modelValue ?? ''" @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)">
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
