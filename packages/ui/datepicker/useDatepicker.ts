import {isRef, onBeforeUnmount, onMounted, onUpdated, Ref, shallowRef, ShallowRef, unref, watch} from "vue";
import {Datepicker} from "./Datepicker";
import {DatepickerApi, DatepickerOptionsInput} from "./types";

export function useDatepicker(
    options: DatepickerOptionsInput | Ref<DatepickerOptionsInput> = {},
): [ShallowRef<HTMLElement | undefined>, ShallowRef<DatepickerApi | undefined>]
{
    const root = shallowRef<HTMLElement>();
    const api = shallowRef<DatepickerApi>();

    function sync(): void
    {
        if (api.value?.rootNode() === root.value) {
            return;
        }
        api.value?.destroy();
        api.value = root.value ? Datepicker(root.value, unref(options)) : undefined;
    }

    onMounted(sync);

    // The root may be toggled by v-if
    watch(root, sync, {flush: 'post'});

    // v-model changes the value without any event
    onUpdated(() => api.value?.refresh());

    if (isRef(options)) {
        watch(options, (value) => api.value?.reInit(value), {deep: true});
    }

    onBeforeUnmount(() => {
        api.value?.destroy();
        api.value = undefined;
    });

    return [root, api];
}
