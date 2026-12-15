<template>
    <div v-if="radio" class="block-choice" role="radiogroup" :id="id">
        <label v-for="option in field.options" class="block-choice-option" :class="{'is-checked': option.value === modelValue}">
            <input type="radio" class="block-choice-input" :name="id" :value="option.value" :checked="option.value === modelValue" @change="emit('update:modelValue', option.value)">
            <span class="block-choice-radio" aria-hidden="true"></span>
            <span>{{ option.label }}</span>
        </label>
    </div>
    <e-select v-else :id="id" :model-value="modelValue ?? ''" :options="items" :config="config" @update:model-value="emit('update:modelValue', $event as string)"></e-select>
</template>

<script lang="ts" setup>
import {computed} from "vue";
import {ESelect, SelectItem, SelectOptionsInput} from "../../../select";
import {BlockField} from "../../types";

const props = defineProps<{
    field: BlockField,
    id: string,
    modelValue?: string | null,
}>();

const emit = defineEmits<{
    (event: 'update:modelValue', value: string): void,
}>();

const radio = computed(() => props.field.display === 'radio' || (props.field.display !== 'select' && (props.field.options?.length ?? 0) <= 4));
const items = computed<SelectItem[]>(() => (props.field.options ?? []).map((option) => ({id: option.value, text: option.label})));
const config: SelectOptionsInput = {search: false};
</script>
