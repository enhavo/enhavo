import {BlockFieldType} from "./types";
import EBlockFieldText from "./components/fields/EBlockFieldText.vue";
import EBlockFieldTextarea from "./components/fields/EBlockFieldTextarea.vue";
import EBlockFieldWysiwyg from "./components/fields/EBlockFieldWysiwyg.vue";
import EBlockFieldImage from "./components/fields/EBlockFieldImage.vue";
import EBlockFieldGallery from "./components/fields/EBlockFieldGallery.vue";
import EBlockFieldChoice from "./components/fields/EBlockFieldChoice.vue";
import EBlockFieldCheckbox from "./components/fields/EBlockFieldCheckbox.vue";
import EBlockFieldList from "./components/fields/EBlockFieldList.vue";

const plain = (value: any) => typeof value === 'string' ? value.trim() : '';

/** Strips the markup of the wysiwyg editor */
export function htmlToText(html: string): string
{
    if (!html) {
        return '';
    }
    const element = document.createElement('div');
    element.innerHTML = html.replace(/<\/(p|h\d|li|blockquote)>/g, ' </$1>');
    return (element.textContent ?? '').replace(/\s+/g, ' ').trim();
}

/** Add your own types by passing them to the field-types prop of <e-block-list> */
export const defaultFieldTypes: Record<string, BlockFieldType> = {
    text: {component: EBlockFieldText, skeleton: 'line', defaultValue: () => '', text: plain},
    textarea: {component: EBlockFieldTextarea, skeleton: 'lines', defaultValue: () => '', text: plain},
    wysiwyg: {component: EBlockFieldWysiwyg, skeleton: 'lines', defaultValue: () => '', text: htmlToText},
    image: {component: EBlockFieldImage, skeleton: 'image', defaultValue: () => null},
    gallery: {component: EBlockFieldGallery, skeleton: 'gallery', defaultValue: () => [], text: (value) => Array.isArray(value) ? value.map((image) => image?.name).filter(Boolean).join(', ') : ''},
    choice: {component: EBlockFieldChoice, skeleton: 'choice', defaultValue: (field) => field.options?.[0]?.value ?? null},
    checkbox: {component: EBlockFieldCheckbox, skeleton: 'choice', ownLabel: true, defaultValue: () => false},
    list: {component: EBlockFieldList, skeleton: 'none', ownLabel: true},
};
