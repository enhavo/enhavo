import {computed, ComputedRef, inject, InjectionKey, nextTick, reactive, ref, Ref} from "vue";
import {cloneNode, createBlock, findNode, insertNode, moveNode, removeNode} from "./tree";
import {BlockAddMenu, BlockFieldType, BlockListMessages, BlockNode, BlockType, DropTarget} from "./types";

export const defaultMessages: BlockListMessages = {
    addBlock: 'Add block',
    search: 'Search blocks',
    noBlockTypes: 'No matching blocks',
    emptyList: 'No blocks yet',
    collapse: 'Collapse',
    expand: 'Expand',
    collapseAll: 'Collapse all',
    expandAll: 'Expand all',
    minimap: 'Minimap',
    minimapSortable: 'Sort in minimap',
    hide: 'Hide in frontend',
    show: 'Show in frontend',
    moveUp: 'Move up',
    moveDown: 'Move down',
    duplicate: 'Duplicate',
    delete: 'Delete',
    confirmDelete: 'Click again to delete',
    drag: 'Drag to move',
    upload: 'Upload',
    replace: 'Replace',
    remove: 'Remove',
    addImages: 'Add images',
    sortImages: 'Drag or press Alt + arrow keys to sort, Delete to remove',
    link: 'Link URL',
    unknownType: 'Unknown block type',
    blocks: (count) => count === 1 ? '1 block' : `${count} blocks`,
};

export interface DragState
{
    active: boolean;
    node: BlockNode | null;
    /** Pointer in the viewport, for the ghost */
    x: number;
    y: number;
    target: DropTarget | null;
}

export interface BlockListContext
{
    root: ComputedRef<BlockNode>;
    types: ComputedRef<Record<string, BlockType>>;
    fieldTypes: ComputedRef<Record<string, BlockFieldType>>;
    messages: ComputedRef<BlockListMessages>;
    addMenu: ComputedRef<BlockAddMenu>;
    collapsed: Set<string>;
    hovered: Ref<string | null>;
    flashed: Ref<string | null>;
    /** Block whose first field gets the focus after it was added */
    focusRequest: Ref<string | null>;
    drag: DragState;
    typeOf(node: BlockNode): BlockType | undefined;
    labelOf(node: BlockNode): string;
    previewOf(node: BlockNode): string;
    allowedTypes(list: BlockNode): BlockType[];
    isAllowed(list: BlockNode, typeName: string): boolean;
    nodeOf(uuid: string): BlockNode | null;
    add(list: BlockNode, index: number, type: BlockType): void;
    remove(node: BlockNode): void;
    duplicate(node: BlockNode): void;
    moveBy(node: BlockNode, step: number): void;
    moveTo(node: BlockNode, list: BlockNode, index: number): void;
    toggleEnable(node: BlockNode): void;
    toggleCollapse(node: BlockNode): void;
    setAllCollapsed(collapsed: boolean): void;
    /** Scroll to a block and make it blink */
    reveal(uuid: string, align?: 'start' | 'nearest'): void;
    /** Set by the list component */
    startDrag(node: BlockNode, event: PointerEvent, onClick?: () => void): void;
    scrollToBlock(uuid: string, align: 'start' | 'nearest'): void;
    change(): void;
}

export const BLOCK_LIST_KEY: InjectionKey<BlockListContext> = Symbol('block-list');

export function useBlockListContext(): BlockListContext
{
    const context = inject(BLOCK_LIST_KEY);
    if (!context) {
        throw new Error('Block list components must be used inside of <e-block-list>');
    }
    return context;
}

export function createBlockListContext(options: {
    root: () => BlockNode,
    types: () => BlockType[],
    fieldTypes: () => Record<string, BlockFieldType>,
    rootTypes: () => string[] | undefined,
    messages: () => Partial<BlockListMessages>,
    addMenu?: () => BlockAddMenu,
    onChange: () => void,
}): BlockListContext
{
    const root = computed(options.root);
    const types = computed(() => Object.fromEntries(options.types().map((type) => [type.name, type])));
    const fieldTypes = computed(options.fieldTypes);
    const messages = computed(() => ({...defaultMessages, ...options.messages()}));
    const addMenu = computed(() => options.addMenu?.() ?? 'list');
    const collapsed = reactive(new Set<string>());
    const hovered = ref<string | null>(null);
    const flashed = ref<string | null>(null);
    const focusRequest = ref<string | null>(null);
    const drag = reactive<DragState>({active: false, node: null, x: 0, y: 0, target: null});
    let flashTimer = 0;

    function typeOf(node: BlockNode): BlockType | undefined
    {
        return types.value[node.name ?? ''];
    }

    function labelOf(node: BlockNode): string
    {
        return typeOf(node)?.label ?? node.name ?? '';
    }

    function previewOf(node: BlockNode): string
    {
        const type = typeOf(node);
        if (!type || !node.block) {
            return '';
        }
        if (type.preview) {
            return type.preview(node.block);
        }
        for (const field of type.fields) {
            const text = fieldTypes.value[field.type]?.text?.(node.block[field.name]);
            if (text) {
                return text.length > 60 ? `${text.slice(0, 60)}…` : text;
            }
        }
        return '';
    }

    function nodeOf(uuid: string): BlockNode | null
    {
        return findNode(root.value, uuid)?.node ?? null;
    }

    function allowedTypes(list: BlockNode): BlockType[]
    {
        const all = options.types();
        let names: string[] | undefined;
        if (list.type === 'root') {
            names = options.rootTypes();
        } else {
            const parent = findNode(root.value, list.uuid)?.parent;
            names = parent && typeOf(parent)?.fields.find((field) => field.name === list.property)?.blockTypes;
        }
        return names ? all.filter((type) => names.includes(type.name)) : all;
    }

    function isAllowed(list: BlockNode, typeName: string): boolean
    {
        return allowedTypes(list).some((type) => type.name === typeName);
    }

    function change(): void
    {
        options.onChange();
    }

    function add(list: BlockNode, index: number, type: BlockType): void
    {
        const node = createBlock(type, fieldTypes.value);
        insertNode(list, index, node);
        focusRequest.value = node.uuid;
        change();
        reveal(node.uuid, 'nearest');
    }

    function remove(node: BlockNode): void
    {
        removeNode(root.value, node.uuid);
        collapsed.delete(node.uuid);
        change();
    }

    function duplicate(node: BlockNode): void
    {
        const found = findNode(root.value, node.uuid);
        if (!found?.parent) {
            return;
        }
        const copy = cloneNode(node);
        insertNode(found.parent, found.index + 1, copy);
        change();
        reveal(copy.uuid, 'nearest');
    }

    function moveBy(node: BlockNode, step: number): void
    {
        const found = findNode(root.value, node.uuid);
        if (!found?.parent) {
            return;
        }
        const index = found.index + step;
        if (index < 0 || index >= found.parent.children.length) {
            return;
        }
        found.parent.children.splice(found.index, 1);
        found.parent.children.splice(index, 0, node);
        change();
        reveal(node.uuid, 'nearest');
    }

    function moveTo(node: BlockNode, list: BlockNode, index: number): void
    {
        if (moveNode(root.value, node.uuid, list, index)) {
            change();
            reveal(node.uuid, 'nearest');
        }
    }

    function toggleEnable(node: BlockNode): void
    {
        node.enable = node.enable === false;
        change();
    }

    function toggleCollapse(node: BlockNode): void
    {
        collapsed.has(node.uuid) ? collapsed.delete(node.uuid) : collapsed.add(node.uuid);
    }

    function setAllCollapsed(value: boolean): void
    {
        const visit = (node: BlockNode) => {
            if (node.type === 'block') {
                value ? collapsed.add(node.uuid) : collapsed.delete(node.uuid);
            }
            node.children.forEach(visit);
        };
        visit(root.value);
    }

    function reveal(uuid: string, align: 'start' | 'nearest' = 'start'): void
    {
        // A collapsed ancestor hides the block
        let found = findNode(root.value, uuid);
        while (found?.parent) {
            collapsed.delete(found.parent.uuid);
            found = findNode(root.value, found.parent.uuid);
        }
        nextTick(() => {
            context.scrollToBlock(uuid, align);
            flashed.value = uuid;
            window.clearTimeout(flashTimer);
            flashTimer = window.setTimeout(() => flashed.value = null, 1200);
        });
    }

    const context: BlockListContext = {
        root, types, fieldTypes, messages, addMenu, collapsed, hovered, flashed, focusRequest, drag,
        typeOf, labelOf, previewOf, allowedTypes, isAllowed, nodeOf,
        add, remove, duplicate, moveBy, moveTo, toggleEnable, toggleCollapse, setAllCollapsed, reveal, change,
        startDrag: () => undefined,
        scrollToBlock: () => undefined,
    };
    return context;
}
