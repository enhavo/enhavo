import {BlockFieldType, BlockNode, BlockType} from "./types";

export function uuid(): string
{
    if (globalThis.crypto?.randomUUID) {
        return globalThis.crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
        const random = Math.random() * 16 | 0;
        return (char === 'x' ? random : (random & 0x3 | 0x8)).toString(16);
    });
}

export function createRoot(children: BlockNode[] = []): BlockNode
{
    return {uuid: uuid(), type: 'root', name: null, property: null, enable: true, block: null, children};
}

export function createList(property: string, children: BlockNode[] = []): BlockNode
{
    return {uuid: uuid(), type: 'list', name: null, property, enable: true, block: null, children};
}

/**
 * Data overrides the defaults. A list field takes an array of blocks as data.
 */
export function createBlock(
    type: BlockType,
    fieldTypes: Record<string, BlockFieldType> = {},
    data: Record<string, any> = {},
): BlockNode
{
    const block: Record<string, any> = {};
    const children: BlockNode[] = [];

    for (const field of type.fields) {
        if (field.type === 'list') {
            children.push(createList(field.name, Array.isArray(data[field.name]) ? data[field.name] : []));
        } else if (field.name in data) {
            block[field.name] = data[field.name];
        } else if (field.default !== undefined) {
            block[field.name] = clone(field.default);
        } else {
            block[field.name] = fieldTypes[field.type]?.defaultValue?.(field) ?? null;
        }
    }

    return {uuid: uuid(), type: 'block', name: type.name, property: null, enable: true, block, children};
}

/** The list of a list field, created if it is missing */
export function listOf(block: BlockNode, property: string): BlockNode
{
    let list = block.children.find((child) => child.type === 'list' && child.property === property);
    if (!list) {
        list = createList(property);
        block.children.push(list);
    }
    return list;
}

export interface FoundNode
{
    node: BlockNode;
    parent: BlockNode | null;
    index: number;
}

export function findNode(root: BlockNode, id: string, parent: BlockNode | null = null, index = -1): FoundNode | null
{
    if (root.uuid === id) {
        return {node: root, parent, index};
    }
    for (let i = 0; i < root.children.length; i++) {
        const found = findNode(root.children[i], id, root, i);
        if (found) {
            return found;
        }
    }
    return null;
}

export function contains(ancestor: BlockNode, id: string): boolean
{
    return ancestor.uuid === id || ancestor.children.some((child) => contains(child, id));
}

export function walk(node: BlockNode, callback: (node: BlockNode, parent: BlockNode | null) => void, parent: BlockNode | null = null): void
{
    callback(node, parent);
    node.children.forEach((child) => walk(child, callback, node));
}

export function countBlocks(node: BlockNode): number
{
    let count = 0;
    walk(node, (child) => child.type === 'block' && count++);
    return count;
}

export function insertNode(list: BlockNode, index: number, node: BlockNode): void
{
    list.children.splice(Math.max(0, Math.min(index, list.children.length)), 0, node);
}

export function removeNode(root: BlockNode, id: string): BlockNode | null
{
    const found = findNode(root, id);
    if (!found?.parent) {
        return null;
    }
    found.parent.children.splice(found.index, 1);
    return found.node;
}

/**
 * Index counts in the target list as it is before the move.
 * Returns false if the block would land inside itself or stays where it is.
 */
export function moveNode(root: BlockNode, id: string, target: BlockNode, index: number): boolean
{
    const found = findNode(root, id);
    if (!found?.parent || contains(found.node, target.uuid)) {
        return false;
    }
    if (found.parent === target && (index === found.index || index === found.index + 1)) {
        return false;
    }
    found.parent.children.splice(found.index, 1);
    if (found.parent === target && found.index < index) {
        index--;
    }
    insertNode(target, index, found.node);
    return true;
}

/** Deep copy with new uuids */
export function cloneNode(node: BlockNode): BlockNode
{
    const copy: BlockNode = clone(node);
    walk(copy, (child) => child.uuid = uuid());
    return copy;
}

function clone<T>(value: T): T
{
    return value === undefined ? value : JSON.parse(JSON.stringify(value));
}
