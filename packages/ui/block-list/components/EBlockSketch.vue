<template>
    <div class="block-sketch" aria-hidden="true">
        <div v-for="(row, i) in rows" :key="i" class="block-sketch-row">
            <div v-for="field in row" :key="field.name" class="block-sketch-field" :class="`is-${kindOf(field)}`" :style="{flex: `${field.width ?? 1} 1 0`}">
                <template v-if="kindOf(field) === 'wysiwyg'">
                    <span class="block-sketch-toolbar"><i></i><i></i><i></i></span>
                    <span class="block-sketch-box"><i></i><i></i><i></i></span>
                </template>
                <span v-else-if="kindOf(field) === 'lines'" class="block-sketch-box"><i></i><i></i></span>
                <span v-else-if="kindOf(field) === 'image'" class="block-sketch-box"><i></i></span>
                <template v-else-if="kindOf(field) === 'gallery'">
                    <span v-for="n in 4" :key="n" class="block-sketch-box"></span>
                </template>
                <template v-else-if="kindOf(field) === 'radio'">
                    <span v-for="n in Math.min(field.options?.length ?? 2, 4)" :key="n" class="block-sketch-option" :class="{'is-checked': n === 1}"><i></i></span>
                </template>
                <span v-else-if="kindOf(field) === 'checkbox'" class="block-sketch-option"><i></i></span>
                <span v-else-if="kindOf(field) === 'list'" class="block-sketch-box">
                    <i v-for="(color, n) in listColors(field)" :key="n" :style="{'--sketch-color': color}"></i>
                </span>
                <span v-else-if="kindOf(field) !== 'none'" class="block-sketch-box"></span>
            </div>
        </div>
    </div>
</template>

<script lang="ts" setup>
import {computed} from "vue";
import {useBlockListContext} from "../context";
import {BlockField, BlockType} from "../types";

/** Fields drawn per sketch, the rest is cut off */
const MAX_FIELDS = 7;

const props = defineProps<{
    type: BlockType,
}>();

const context = useBlockListContext();

/** Fields side by side share a row, like in the form of the block */
const rows = computed(() => {
    const rows: BlockField[][] = [];
    let used = 1;
    for (const field of props.type.fields.slice(0, MAX_FIELDS)) {
        const width = field.width ?? 1;
        if (used + width > 1.001) {
            rows.push([]);
            used = 0;
        }
        rows[rows.length - 1].push(field);
        used += width;
    }
    return rows;
});

type Kind = 'line' | 'lines' | 'wysiwyg' | 'image' | 'gallery' | 'radio' | 'select' | 'checkbox' | 'list' | 'none';

function kindOf(field: BlockField): Kind
{
    switch (field.type) {
        case 'text': return 'line';
        case 'textarea': return 'lines';
        case 'wysiwyg': return 'wysiwyg';
        case 'image': return 'image';
        case 'gallery': return 'gallery';
        case 'checkbox': return 'checkbox';
        case 'list': return 'list';
        case 'choice': return field.display === 'select' || (field.display !== 'radio' && (field.options?.length ?? 0) > 4) ? 'select' : 'radio';
    }
    // Own field types are drawn like in the minimap
    const skeleton = context.fieldTypes.value[field.type]?.skeleton;
    return skeleton === 'choice' ? 'radio' : skeleton ?? 'line';
}

/** Colors of the first types allowed in a list field, to hint at what goes inside */
function listColors(field: BlockField): string[]
{
    const names = field.blockTypes ?? Object.keys(context.types.value);
    return names.slice(0, 2).map((name) => context.types.value[name]?.color ?? '#cbd5e1');
}
</script>
