<template>
    <div class="e-link-list">
        <section v-for="(group, index) in sections" :key="group.label ?? index" class="list-group">
            <div v-if="group.label" class="list-label">{{ group.label }}</div>
            <a v-for="item in group.items" :key="item.id" :href="item.href ?? '#'" class="list-item"
               :class="{'is-active': item.id === active}" :aria-current="item.id === active ? 'page' : undefined"
               @click="select(item, $event)">
                <slot name="item" :item="item">{{ item.label }}</slot>
            </a>
        </section>
    </div>
</template>

<script lang="ts" setup>
import {computed} from "vue";

export interface ListItem
{
    id: string | number;
    label: string;
    /** Without href the item only changes the active item */
    href?: string;
}

export interface ListGroup
{
    label: string;
    items: ListItem[];
}

const props = defineProps<{
    /** Items with a heading per group */
    groups?: ListGroup[],
    /** Items without groups, if given the groups are not used */
    items?: ListItem[],
}>();

const sections = computed<{label?: string, items: ListItem[]}[]>(() => props.items ? [{items: props.items}] : props.groups ?? []);

/** Id of the active item */
const active = defineModel<string | number | null>({default: null});

const emit = defineEmits<{
    (event: 'select', item: ListItem): void,
}>();

function select(item: ListItem, event: MouseEvent): void
{
    if (!item.href) {
        event.preventDefault();
    }
    active.value = item.id;
    emit('select', item);
}
</script>
