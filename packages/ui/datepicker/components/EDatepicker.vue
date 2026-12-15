<template>
    <div class="e-datepicker" ref="root">
        <input type="text" :id="id" :name="name" :disabled="disabled" :required="required" v-model="value">
    </div>
</template>

<script lang="ts" setup>
import {computed, toRef} from "vue";
import {useDatepicker} from "../useDatepicker";
import {DatepickerOptionsInput} from "../types";

const props = withDefaults(defineProps<{
    /** date: YYYY-MM-DD, with time: YYYY-MM-DDTHH:mm, week: YYYY-Www, time: HH:mm. A range: [start, end] */
    modelValue?: string | string[] | null,
    /** Pass a stable object, a new object re-initializes the datepicker */
    config?: DatepickerOptionsInput,
    disabled?: boolean,
    required?: boolean,
    id?: string,
    name?: string,
}>(), {
    config: () => ({}),
    disabled: false,
    required: false,
});

const emit = defineEmits<{
    (event: 'update:modelValue', value: string | [string, string]): void,
}>();

// The native input holds a range as "start/end"
const value = computed({
    get: () => {
        if (!Array.isArray(props.modelValue)) {
            return props.modelValue ?? '';
        }
        const [start = '', end = ''] = props.modelValue;
        return start || end ? `${start ?? ''}/${end ?? ''}` : '';
    },
    set: (value: string) => {
        if (!props.config.range) {
            emit('update:modelValue', value);
            return;
        }
        const index = value.indexOf('/');
        emit('update:modelValue', index < 0 ? [value, ''] : [value.slice(0, index), value.slice(index + 1)]);
    },
});

const [root, api] = useDatepicker(toRef(props, 'config'));

defineExpose({api});
</script>
