<template>
    <label class="block-checkbox">
        <input type="checkbox" class="block-checkbox-input" :id="id" :checked="!!modelValue" @change="emit('update:modelValue', ($event.target as HTMLInputElement).checked)">
        <span class="block-checkbox-box" aria-hidden="true"></span>
        <span>{{ field.label }}</span>
    </label>
</template>

<script lang="ts" setup>
import {BlockField} from "../../types";

defineProps<{
    field: BlockField,
    id: string,
    modelValue?: boolean | null,
}>();

const emit = defineEmits<{
    (event: 'update:modelValue', value: boolean): void,
}>();
</script>
