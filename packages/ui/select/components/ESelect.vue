<template>
    <div class="e-select" ref="root">
        <select :id="id" :name="name" :multiple="multiple" :disabled="disabled" v-model="value">
            <option v-if="!multiple && (config.placeholder !== undefined || config.clearable)" value="">{{ config.placeholder ?? '' }}</option>
            <template v-for="group in groups">
                <optgroup v-if="group.label" :label="group.label">
                    <option v-for="option in group.options" :value="option.id" :disabled="option.disabled">{{ option.text }}</option>
                </optgroup>
                <option v-else v-for="option in group.options" :value="option.id" :disabled="option.disabled">{{ option.text }}</option>
            </template>
        </select>
    </div>
</template>

<script lang="ts" setup>
import {computed, toRef} from "vue";
import {useSelect} from "../useSelect";
import {SelectItem, SelectOptionsInput, SelectPlugin} from "../types";

const props = withDefaults(defineProps<{
    modelValue?: string | string[],
    options?: SelectItem[],
    /** Pass a stable object, a new object re-initializes the select */
    config?: SelectOptionsInput,
    /** Pass a stable array, a new array re-initializes the select */
    plugins?: SelectPlugin[],
    multiple?: boolean,
    disabled?: boolean,
    id?: string,
    name?: string,
}>(), {
    options: () => [],
    config: () => ({}),
    plugins: () => [],
    multiple: false,
    disabled: false,
});

const emit = defineEmits<{
    (event: 'update:modelValue', value: string | string[]): void,
}>();

const value = computed({
    get: () => props.modelValue ?? (props.multiple ? [] : ''),
    set: (value) => emit('update:modelValue', value),
});

// Consecutive options with the same group are rendered in one optgroup
const groups = computed(() => {
    const groups: {label?: string, options: SelectItem[]}[] = [];
    for (const option of props.options) {
        const last = groups[groups.length - 1];
        if (last && last.label === option.group) {
            last.options.push(option);
        } else {
            groups.push({label: option.group, options: [option]});
        }
    }
    return groups;
});

const [root, api] = useSelect(toRef(props, 'config'), toRef(props, 'plugins'));

defineExpose({api});
</script>
