import {isRef, onBeforeUnmount, onMounted, onUpdated, Ref, shallowRef, ShallowRef, unref, watch} from "vue";
import {Select} from "./Select";
import {SelectApi, SelectOptionsInput, SelectPlugin} from "./types";

export function useSelect(
    options: SelectOptionsInput | Ref<SelectOptionsInput> = {},
    plugins: SelectPlugin[] | Ref<SelectPlugin[]> = [],
): [ShallowRef<HTMLElement | undefined>, ShallowRef<SelectApi | undefined>]
{
    const root = shallowRef<HTMLElement>();
    const api = shallowRef<SelectApi>();

    function sync(): void
    {
        if (api.value?.rootNode() === root.value) {
            return;
        }
        api.value?.destroy();
        api.value = root.value ? Select(root.value, unref(options), unref(plugins)) : undefined;
    }

    onMounted(sync);

    // The root may be toggled by v-if
    watch(root, sync, {flush: 'post'});

    // v-model changes the selection without any event
    onUpdated(() => api.value?.refresh());

    if (isRef(options)) {
        watch(options, (value) => api.value?.reInit(value), {deep: true});
    }
    if (isRef(plugins)) {
        watch(plugins, (value) => api.value?.reInit(undefined, value));
    }

    onBeforeUnmount(() => {
        api.value?.destroy();
        api.value = undefined;
    });

    return [root, api];
}
