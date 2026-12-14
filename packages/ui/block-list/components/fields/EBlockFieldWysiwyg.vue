<template>
    <div class="block-wysiwyg" :class="{'is-focused': editor?.isFocused}">
        <div v-if="editor" class="block-wysiwyg-toolbar" @mousedown.prevent>
            <button v-for="tool in tools" type="button" class="block-wysiwyg-tool" :class="{'is-active': tool.active()}" :title="tool.label" :aria-label="tool.label" :aria-pressed="tool.active()" @click="tool.run()">
                <e-block-icon :name="tool.icon" />
                <span v-if="tool.text" class="block-wysiwyg-tool-text">{{ tool.text }}</span>
            </button>
        </div>
        <editor-content :editor="editor" class="block-wysiwyg-content" :id="id" />
    </div>
</template>

<script lang="ts" setup>
import {EditorContent, useEditor} from "@tiptap/vue-3";
import StarterKit from "@tiptap/starter-kit";
import Underline from "@tiptap/extension-underline";
import Link from "@tiptap/extension-link";
import {watch} from "vue";
import {useBlockListContext} from "../../context";
import {BlockField} from "../../types";
import EBlockIcon, {BlockIconName} from "../EBlockIcon.vue";

const props = defineProps<{
    field: BlockField,
    id: string,
    modelValue?: string | null,
}>();

const emit = defineEmits<{
    (event: 'update:modelValue', value: string): void,
}>();

const messages = useBlockListContext().messages;

const editor = useEditor({
    content: props.modelValue ?? '',
    extensions: [
        StarterKit.configure({heading: {levels: [2, 3]}}),
        Underline,
        Link.configure({openOnClick: false}),
    ],
    editorProps: {attributes: {class: 'block-wysiwyg-editor'}},
    onUpdate: ({editor}) => emit('update:modelValue', editor.isEmpty ? '' : editor.getHTML()),
});

// Changes from outside, e.g. undo of the whole list
watch(() => props.modelValue, (value) => {
    const current = editor.value?.isEmpty ? '' : editor.value?.getHTML();
    if (editor.value && (value ?? '') !== current) {
        editor.value.commands.setContent(value ?? '', false);
    }
});

interface Tool
{
    icon: BlockIconName;
    label: string;
    text?: string;
    active(): boolean;
    run(): void;
}

const chain = () => editor.value.chain().focus();
const tools: Tool[] = [
    {icon: 'bold', label: 'Bold', active: () => editor.value.isActive('bold'), run: () => chain().toggleBold().run()},
    {icon: 'italic', label: 'Italic', active: () => editor.value.isActive('italic'), run: () => chain().toggleItalic().run()},
    {icon: 'underline', label: 'Underline', active: () => editor.value.isActive('underline'), run: () => chain().toggleUnderline().run()},
    {icon: 'heading', label: 'Heading 2', text: '2', active: () => editor.value.isActive('heading', {level: 2}), run: () => chain().toggleHeading({level: 2}).run()},
    {icon: 'heading', label: 'Heading 3', text: '3', active: () => editor.value.isActive('heading', {level: 3}), run: () => chain().toggleHeading({level: 3}).run()},
    {icon: 'bulletList', label: 'Bullet list', active: () => editor.value.isActive('bulletList'), run: () => chain().toggleBulletList().run()},
    {icon: 'orderedList', label: 'Numbered list', active: () => editor.value.isActive('orderedList'), run: () => chain().toggleOrderedList().run()},
    {icon: 'quote', label: 'Quote', active: () => editor.value.isActive('blockquote'), run: () => chain().toggleBlockquote().run()},
    {icon: 'link', label: 'Link', active: () => editor.value.isActive('link'), run: editLink},
];

function editLink(): void
{
    const previous = editor.value.getAttributes('link').href ?? '';
    const url = window.prompt(messages.value.link, previous);
    if (url === null) {
        return;
    }
    if (url === '') {
        chain().extendMarkRange('link').unsetLink().run();
    } else {
        chain().extendMarkRange('link').setLink({href: url}).run();
    }
}
</script>
