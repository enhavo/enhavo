import {BlockFieldType, BlockImage, BlockNode, BlockType} from "./types";
import {ComposeResult} from "./compose";
import {createBlock} from "./tree";

const textTypes = ['text', 'textarea', 'wysiwyg'];

/**
 * Turns the answer into nodes. Unknown types, options and picture numbers are dropped,
 * so a wrong answer can not break the list.
 */
export function composeToNodes(
    result: ComposeResult,
    types: BlockType[],
    images: BlockImage[],
    fieldTypes: Record<string, BlockFieldType> = {},
    rootTypes: string[] = [],
): {nodes: BlockNode[], usedImages: Set<number>}
{
    const byName = new Map(types.map((type) => [type.name, type]));
    const usedImages = new Set<number>();

    /** Picture numbers in a value like "3" or "1, 4, 5" */
    const numbers = (value: string): number[] => (value.match(/\d+/g) ?? [])
        .map(Number)
        .filter((number) => number >= 1 && number <= images.length);

    const image = (number: number): BlockImage => {
        usedImages.add(number);
        return {...images[number - 1]};
    };

    const convert = (blocks: any, allowed: string[]): BlockNode[] => {
        if (!Array.isArray(blocks)) {
            return [];
        }
        const nodes: BlockNode[] = [];
        for (const composed of blocks) {
            const type = byName.get(composed?.type);
            if (!type || (allowed.length && !allowed.includes(type.name))) {
                continue;
            }
            const values = new Map<string, string>((Array.isArray(composed.fields) ? composed.fields : [])
                .filter((field: any) => typeof field?.name === 'string' && typeof field?.value === 'string')
                .map((field: any) => [field.name, field.value]));
            const lists = new Map<string, any>((Array.isArray(composed.lists) ? composed.lists : [])
                .map((list: any) => [list?.name, list?.blocks]));

            const data: Record<string, any> = {};
            for (const field of type.fields) {
                if (field.type === 'list') {
                    if (lists.has(field.name)) {
                        data[field.name] = convert(lists.get(field.name), field.blockTypes ?? []);
                    }
                    continue;
                }
                if (!values.has(field.name)) {
                    continue;
                }
                const value = values.get(field.name)!.trim();
                if (textTypes.includes(field.type)) {
                    data[field.name] = value;
                } else if (field.type === 'choice' && field.options?.some((option) => option.value === value)) {
                    data[field.name] = value;
                } else if (field.type === 'checkbox' && (value === 'true' || value === 'false')) {
                    data[field.name] = value === 'true';
                } else if (field.type === 'image') {
                    const [number] = numbers(value);
                    data[field.name] = number ? image(number) : null;
                } else if (field.type === 'gallery') {
                    const all = numbers(value);
                    data[field.name] = (field.max ? all.slice(0, field.max) : all).map(image);
                }
            }
            nodes.push(createBlock(type, fieldTypes, data));
        }
        return nodes;
    };

    return {nodes: convert(result.blocks, rootTypes), usedImages};
}
