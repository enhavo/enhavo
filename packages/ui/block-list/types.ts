import type {Component} from "vue";

/**
 * Same structure as the Node entity of the enhavo BlockBundle:
 * root → block → list (one per list field of the block) → block → …
 */
export type BlockNodeType = 'root' | 'list' | 'block';

export interface BlockNode
{
    uuid: string;
    type: BlockNodeType;
    /** Key of the block type, only for type block */
    name?: string | null;
    /** Name of the list field in the parent block, only for type list */
    property?: string | null;
    /** Disabled blocks stay in the list but are not rendered in the frontend */
    enable?: boolean;
    /** Field values, only for type block */
    block?: Record<string, any> | null;
    /** Root and list: blocks. Block: one list per list field */
    children: BlockNode[];
}

export interface BlockFieldOption
{
    value: string;
    label: string;
}

export interface BlockField
{
    /** Key in the data of the block */
    name: string;
    /** Key of a field type, e.g. text, textarea, wysiwyg, image, gallery, choice, checkbox or list */
    type: string;
    label?: string;
    /** What the field is for, read by the AI that arranges content into blocks */
    description?: string;
    placeholder?: string;
    default?: any;
    /** Share of the row, e.g. 0.5 for two fields side by side. Default 1 */
    width?: number;
    /** choice */
    options?: BlockFieldOption[];
    /** choice, default: radio for up to 4 options */
    display?: 'radio' | 'select';
    /** textarea */
    rows?: number;
    /** list: allowed block types, default all */
    blockTypes?: string[];
    /** gallery: most images, default unlimited */
    max?: number;
    /** image and gallery: store the file somewhere and return the value, default: data url */
    upload?(file: File): Promise<BlockImage>;
}

export interface BlockImage
{
    url: string;
    name?: string;
}

export interface BlockType
{
    /** Key, stored in the name of the node */
    name: string;
    label: string;
    /** Groups the types in the add menu */
    group?: string;
    /** When to use the block, read by the AI that arranges content into blocks */
    description?: string;
    /** Accent in the list and the minimap */
    color?: string;
    fields: BlockField[];
    /** Short text next to the label, default: the text of the first text field */
    preview?(data: Record<string, any>): string;
}

/** list: names in columns, sketch: a drawing of the fields of each block */
export type BlockAddMenu = 'list' | 'sketch';

/** How the minimap draws a field */
export type BlockSkeleton = 'line' | 'lines' | 'image' | 'gallery' | 'choice' | 'none';

export interface BlockFieldType
{
    /** Gets the props field, node, id and modelValue and emits update:modelValue */
    component: Component;
    skeleton: BlockSkeleton;
    /** The component renders the label itself */
    ownLabel?: boolean;
    defaultValue?(field: BlockField): any;
    /** Plain text of a value, for the preview of a block */
    text?(value: any): string;
}

export interface BlockListMessages
{
    addBlock: string;
    search: string;
    noBlockTypes: string;
    emptyList: string;
    collapse: string;
    expand: string;
    collapseAll: string;
    expandAll: string;
    minimap: string;
    minimapSortable: string;
    hide: string;
    show: string;
    moveUp: string;
    moveDown: string;
    duplicate: string;
    delete: string;
    confirmDelete: string;
    drag: string;
    upload: string;
    replace: string;
    remove: string;
    addImages: string;
    sortImages: string;
    link: string;
    unknownType: string;
    blocks(count: number): string;
}

export interface DropTarget
{
    list: BlockNode;
    index: number;
    /** Line where the block will land, in coordinates of the scroll content */
    top: number;
    left: number;
    width: number;
}

/** Texts of <e-block-compose> */
export interface BlockComposeMessages
{
    content: string;
    contentPlaceholder: string;
    pictures: string;
    addPictures: string;
    remove: string;
    prompt: string;
    promptPlaceholder: string;
    allowRewrite: string;
    model: string;
    submit: string;
    cancel: string;
    proposal: string;
    suggestions: string;
    replace: string;
    append: string;
    discard: string;
    missingInput: string;
    working(seconds: number): string;
    /** Shown when the selected model can not see pictures */
    noVision: string;
    unused(names: string[]): string;
}
