<template>
    <div ref="root" class="block-add" :class="[`is-${variant}`, {'is-open': open, 'is-up': up}]">
        <button type="button" class="block-add-button" :aria-expanded="open" :aria-label="messages.addBlock" :title="variant === 'between' ? messages.addBlock : undefined" @click="toggle">
            <e-block-icon name="add" />
            <span v-if="variant !== 'between'">{{ variant === 'empty' ? messages.emptyList + ' · ' + messages.addBlock : messages.addBlock }}</span>
        </button>
        <div v-if="open" class="block-add-menu" :class="`is-${context.addMenu.value}`" role="menu" :style="{'--menu-shift': `${shift}px`, '--menu-columns': columns, '--menu-tiles': tiles}" @keydown="onKeydown">
            <div v-if="types.length > SEARCH_FROM" class="block-add-search">
                <e-block-icon name="search" />
                <input ref="search" v-model="term" type="text" :placeholder="messages.search" :aria-label="messages.search">
            </div>
            <div class="block-add-options">
                <div v-for="group in groups" :key="group.label" class="block-add-section" :class="{'is-plain': !group.label}">
                    <div v-if="group.label" class="block-add-group">{{ group.label }}</div>
                    <div v-if="context.addMenu.value === 'sketch'" class="block-add-tiles">
                        <button v-for="type in group.types" :key="type.name" type="button" class="block-add-option block-add-tile" role="menuitem" :title="type.label" :style="{'--block-color': type.color}" @click="add(type)">
                            <e-block-sketch :type="type" />
                            <span class="block-add-label">{{ type.label }}</span>
                        </button>
                    </div>
                    <template v-else>
                        <button v-for="type in group.types" :key="type.name" type="button" class="block-add-option" role="menuitem" :title="type.label" @click="add(type)">
                            <span class="block-add-color" :style="{background: type.color}"></span>
                            <span class="block-add-label">{{ type.label }}</span>
                        </button>
                    </template>
                </div>
                <div v-if="filtered.length === 0" class="block-add-none">{{ messages.noBlockTypes }}</div>
            </div>
        </div>
    </div>
</template>

<script lang="ts" setup>
import {computed, nextTick, onBeforeUnmount, ref} from "vue";
import {useBlockListContext} from "../context";
import {BlockNode, BlockType} from "../types";
import EBlockIcon from "./EBlockIcon.vue";
import EBlockSketch from "./EBlockSketch.vue";

const SEARCH_FROM = 6;

const props = defineProps<{
    list: BlockNode,
    index: number,
    variant: 'between' | 'end' | 'empty',
}>();

const context = useBlockListContext();
const messages = context.messages;
const root = ref<HTMLElement>();
const search = ref<HTMLInputElement>();
const open = ref(false);
/** The menu opens upwards if there is not enough space below inside of the list */
const up = ref(false);
const term = ref('');
/** Moves the menu sideways to keep it inside of the list */
const shift = ref(0);

const types = computed(() => context.allowedTypes(props.list));
const filtered = computed(() => {
    const value = term.value.trim().toLowerCase();
    return value === '' ? types.value : types.value.filter((type) => `${type.label} ${type.group ?? ''}`.toLowerCase().includes(value));
});
const groups = computed(() => {
    const groups: {label: string, types: BlockType[]}[] = [];
    for (const type of filtered.value) {
        const label = type.group ?? '';
        let group = groups.find((group) => group.label === label);
        if (!group) {
            groups.push(group = {label, types: []});
        }
        group.types.push(type);
    }
    return groups;
});

const MAX_COLUMNS = 4;
/** One column per group, without groups one column per few blocks; counted from all types, so the menu keeps its width while searching */
const columns = computed(() => {
    const labels = new Set(types.value.map((type) => type.group ?? ''));
    return labels.size > 1 || !labels.has('')
        ? Math.min(labels.size, MAX_COLUMNS)
        : Math.min(3, Math.max(1, Math.ceil(types.value.length / 6)));
});

const MAX_TILES = 5;
/** Sketch menu: tiles per row */
const tiles = computed(() => Math.max(2, Math.min(MAX_TILES, types.value.length)));

function toggle(): void
{
    // One possible type needs no menu
    if (!open.value && types.value.length === 1) {
        add(types.value[0]);
        return;
    }
    open.value ? close() : show();
}

function show(): void
{
    open.value = true;
    up.value = false;
    shift.value = 0;
    term.value = '';
    document.addEventListener('pointerdown', onOutside, true);
    nextTick(() => {
        const menu = root.value?.querySelector<HTMLElement>(':scope > .block-add-menu');
        const button = root.value?.querySelector<HTMLElement>(':scope > .block-add-button');
        const scroller = root.value?.closest('.e-block-list > .block-list-main > .block-list-scroller');
        if (menu && button && scroller) {
            const area = scroller.getBoundingClientRect();
            const rect = button.getBoundingClientRect();
            const below = area.bottom - rect.bottom;
            up.value = menu.offsetHeight > below && rect.top - area.top > below;
            const box = menu.getBoundingClientRect();
            const MARGIN = 8;
            if (box.width > area.width - 2 * MARGIN) {
                shift.value = area.left + (area.width - box.width) / 2 - box.left;
            } else if (box.left < area.left + MARGIN) {
                shift.value = area.left + MARGIN - box.left;
            } else if (box.right > area.right - MARGIN) {
                shift.value = area.right - MARGIN - box.right;
            }
        }
        (search.value ?? root.value?.querySelector<HTMLElement>(':scope > .block-add-menu .block-add-option'))?.focus({preventScroll: true});
    });
}

function close(): void
{
    open.value = false;
    document.removeEventListener('pointerdown', onOutside, true);
}

function add(type: BlockType): void
{
    close();
    context.add(props.list, props.index, type);
}

function onOutside(event: PointerEvent): void
{
    if (!root.value?.contains(event.target as Node)) {
        close();
    }
}

function onKeydown(event: KeyboardEvent): void
{
    const options = Array.from(root.value?.querySelectorAll<HTMLElement>(':scope > .block-add-menu .block-add-option') ?? []);
    const current = options.indexOf(document.activeElement as HTMLElement);
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close();
        root.value?.querySelector<HTMLElement>(':scope > .block-add-button')?.focus();
    } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || (current >= 0 && (event.key === 'ArrowRight' || event.key === 'ArrowLeft'))) {
        event.preventDefault();
        const next = event.key === 'ArrowDown' || event.key === 'ArrowRight' ? current + 1 : current - 1;
        options[Math.max(0, Math.min(options.length - 1, next))]?.focus();
    } else if (event.key === 'Enter' && document.activeElement === search.value && filtered.value.length > 0) {
        event.preventDefault();
        add(filtered.value[0]);
    }
}

onBeforeUnmount(close);
</script>
