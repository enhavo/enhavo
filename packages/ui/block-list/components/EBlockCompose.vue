<template>
    <div class="e-block-compose">
        <div class="block-compose-form">
            <label class="block-compose-field">
                <span class="block-compose-label">{{ text.content }}</span>
                <textarea v-model="content" rows="10" :placeholder="text.contentPlaceholder" :disabled="loading"></textarea>
            </label>

            <div class="block-compose-field">
                <span class="block-compose-label">{{ text.pictures }}</span>
                <ul class="block-compose-images" :class="{'is-over': over}" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="onDrop">
                    <li v-for="(image, index) in images" :key="image.key" class="block-compose-image">
                        <img :src="image.original.url" :alt="image.original.name ?? ''">
                        <span class="block-compose-number">{{ index + 1 }}</span>
                        <button type="button" class="block-compose-remove" :title="text.remove" :aria-label="text.remove" :disabled="loading" @click="images.splice(index, 1)">
                            <e-block-icon name="close" />
                        </button>
                    </li>
                    <li v-for="n in pending" :key="`pending-${n}`" class="block-compose-image is-loading"><e-block-icon name="image" /></li>
                    <li v-if="images.length + pending < maxImages">
                        <button type="button" class="block-compose-add" :disabled="loading" @click="input?.click()">
                            <e-block-icon name="add" />
                            <span>{{ text.addPictures }}</span>
                        </button>
                    </li>
                </ul>
                <input ref="input" type="file" accept="image/*" multiple hidden @change="onChange">
            </div>

            <label class="block-compose-field">
                <span class="block-compose-label">{{ text.prompt }}</span>
                <textarea v-model="prompt" rows="2" :placeholder="text.promptPlaceholder" :disabled="loading"></textarea>
            </label>

            <div class="block-compose-actions">
                <label class="block-compose-check">
                    <input v-model="allowRewrite" type="checkbox" :disabled="loading">
                    <span>{{ text.allowRewrite }}</span>
                </label>
                <select v-model="model" :aria-label="text.model" :disabled="loading">
                    <option v-for="option in models" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
                <button v-if="!loading" type="button" class="block-compose-submit" :disabled="!canSubmit" @click="compose">{{ text.submit }}</button>
                <template v-else>
                    <span class="block-compose-progress">{{ text.working(seconds) }}</span>
                    <button type="button" @click="cancel">{{ text.cancel }}</button>
                </template>
            </div>
            <p v-if="images.length && !selectedModel?.vision" class="block-compose-warning">{{ text.noVision }}</p>
            <p v-if="error" class="block-compose-error" role="alert">{{ error }}</p>
        </div>

        <div v-if="proposal" class="block-compose-result">
            <div class="block-compose-summary">
                <h3>{{ text.proposal }}</h3>
                <p v-if="proposal.notes">{{ proposal.notes }}</p>
                <p v-if="proposal.unused.length" class="block-compose-warning">{{ text.unused(proposal.unused) }}</p>
                <template v-if="proposal.suggestions.length">
                    <h4>{{ text.suggestions }}</h4>
                    <ul>
                        <li v-for="(suggestion, index) in proposal.suggestions" :key="index">{{ suggestion }}</li>
                    </ul>
                </template>
            </div>

            <e-block-list v-model="proposal.root" :block-types="blockTypes" :root-types="rootTypes" :field-types="fieldTypes" :messages="listMessages" :minimap="false" :height="previewHeight"></e-block-list>

            <div class="block-compose-actions">
                <button type="button" class="block-compose-submit" :disabled="!proposal.root.children.length" @click="apply('replace')">{{ text.replace }}</button>
                <button type="button" :disabled="!proposal.root.children.length" @click="apply('append')">{{ text.append }}</button>
                <button type="button" @click="proposal = null">{{ text.discard }}</button>
            </div>
        </div>
    </div>
</template>

<script lang="ts" setup>
import {computed, onBeforeUnmount, ref} from "vue";
import {BlockComposeMessages, BlockFieldType, BlockImage, BlockListMessages, BlockNode, BlockType} from "../types";
import {createRoot} from "../tree";
import {defaultFieldTypes} from "../fields";
import {imageFiles, readImage} from "../upload";
import {ComposeImage, ComposeModel, ComposeRequest, ComposeResponse, composeModels, serializeBlockTypes} from "../compose";
import {composeToNodes} from "../composeNodes";
import EBlockList from "./EBlockList.vue";
import EBlockIcon from "./EBlockIcon.vue";

const defaults: BlockComposeMessages = {
    content: 'Text',
    contentPlaceholder: 'Paste the text of the page here',
    pictures: 'Pictures',
    addPictures: 'Add pictures',
    remove: 'Remove',
    prompt: 'Instructions (optional)',
    promptPlaceholder: 'e.g. start with a big picture, put the FAQ into an accordion',
    allowRewrite: 'Allow the AI to rephrase the text',
    model: 'Model',
    submit: 'Suggest blocks',
    cancel: 'Cancel',
    proposal: 'Suggestion',
    suggestions: 'Pictures that would fit',
    replace: 'Replace the list',
    append: 'Add to the end of the list',
    discard: 'Discard',
    missingInput: 'Enter a text or add pictures first.',
    working: (seconds) => `The AI is arranging the content … ${seconds} s`,
    noVision: 'This model does not see the pictures, it only gets their file names.',
    unused: (names) => `Not used: ${names.join(', ')}`,
};

const props = withDefaults(defineProps<{
    blockTypes: BlockType[],
    fieldTypes?: Record<string, BlockFieldType>,
    rootTypes?: string[],
    /** Server endpoint that takes a ComposeRequest and answers with a ComposeResponse */
    endpoint?: string,
    models?: ComposeModel[],
    maxImages?: number,
    messages?: Partial<BlockComposeMessages>,
    listMessages?: Partial<BlockListMessages>,
    previewHeight?: string,
}>(), {
    fieldTypes: () => ({}),
    rootTypes: () => [],
    endpoint: '/api/block-compose',
    models: () => composeModels,
    maxImages: 20,
    messages: () => ({}),
    listMessages: () => ({}),
    previewHeight: '480px',
});

/** Root of the block list the suggestion is applied to, changed in place */
const root = defineModel<BlockNode>({required: true});

interface ComposeInputImage
{
    key: number;
    /** Goes into the blocks */
    original: BlockImage;
    /** Smaller copy for the AI */
    preview: ComposeImage;
}

const text = computed(() => ({...defaults, ...props.messages}));
const types = computed(() => ({...defaultFieldTypes, ...props.fieldTypes}));

const content = ref('');
const prompt = ref('');
const allowRewrite = ref(false);
const model = ref(props.models[0]?.value);
const images = ref<ComposeInputImage[]>([]);
const pending = ref(0);
const over = ref(false);
const input = ref<HTMLInputElement>();

const loading = ref(false);
const seconds = ref(0);
const error = ref<string | null>(null);
const proposal = ref<{root: BlockNode, notes: string, suggestions: string[], unused: string[]} | null>(null);

let controller: AbortController | null = null;
let timer: ReturnType<typeof setInterval> | null = null;
let nextKey = 0;

const selectedModel = computed(() => props.models.find((option) => option.value === model.value));
const canSubmit = computed(() => !pending.value && (content.value.trim() !== '' || images.value.length > 0));

function onChange(): void
{
    addFiles(imageFiles(input.value?.files));
    input.value!.value = '';
}

function onDrop(event: DragEvent): void
{
    over.value = false;
    addFiles(imageFiles(event.dataTransfer?.files));
}

async function addFiles(files: File[]): Promise<void>
{
    files = files.slice(0, props.maxImages - images.value.length - pending.value);
    pending.value += files.length;
    for (const file of files) {
        try {
            const original = await readImage(file);
            images.value.push({key: nextKey++, original, preview: await shrink(original)});
        } catch (e) {
            error.value = `${file.name}: ${(e as Error)?.message ?? e}`;
        } finally {
            pending.value--;
        }
    }
}

/** The AI does not need more than about 1568 px on the long side, a JPEG keeps the request small */
function shrink(image: BlockImage, size = 1568): Promise<ComposeImage>
{
    return new Promise((resolve, reject) => {
        const element = new Image();
        element.onload = () => {
            const scale = Math.min(1, size / Math.max(element.naturalWidth || size, element.naturalHeight || size));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round((element.naturalWidth || size) * scale));
            canvas.height = Math.max(1, Math.round((element.naturalHeight || size) * scale));
            const context = canvas.getContext('2d')!;
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(element, 0, 0, canvas.width, canvas.height);
            const url = canvas.toDataURL('image/jpeg', 0.85);
            resolve({name: image.name ?? 'picture', mediaType: 'image/jpeg', data: url.slice(url.indexOf(',') + 1)});
        };
        element.onerror = () => reject(new Error('The picture could not be read'));
        element.src = image.url;
    });
}

async function compose(): Promise<void>
{
    if (!canSubmit.value) {
        error.value = text.value.missingInput;
        return;
    }

    const request: ComposeRequest = {
        text: content.value,
        prompt: prompt.value,
        allowRewrite: allowRewrite.value,
        model: model.value,
        blockTypes: serializeBlockTypes(props.blockTypes),
        rootTypes: props.rootTypes,
        // Without vision only the names are needed
        images: images.value.map((image) => selectedModel.value?.vision === false ? {...image.preview, data: ''} : image.preview),
    };
    const originals = images.value.map((image) => image.original);

    error.value = null;
    loading.value = true;
    seconds.value = 0;
    timer = setInterval(() => seconds.value++, 1000);
    controller = new AbortController();

    try {
        const response = await fetch(props.endpoint, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(request),
            signal: controller.signal,
        });
        const body = await response.json().catch(() => ({error: `${response.status} ${response.statusText}`}));
        if (!response.ok) {
            throw new Error(body.error ?? `${response.status} ${response.statusText}`);
        }

        const {result} = body as ComposeResponse;
        const {nodes, usedImages} = composeToNodes(result, props.blockTypes, originals, types.value, props.rootTypes);
        proposal.value = {
            root: createRoot(nodes),
            notes: result.notes ?? '',
            suggestions: Array.isArray(result.suggestions) ? result.suggestions : [],
            unused: originals.flatMap((image, index) => usedImages.has(index + 1) ? [] : [image.name ?? `${index + 1}`]),
        };
    } catch (e) {
        if ((e as Error)?.name !== 'AbortError') {
            error.value = (e as Error)?.message ?? String(e);
        }
    } finally {
        stop();
    }
}

function cancel(): void
{
    controller?.abort();
    stop();
}

function stop(): void
{
    loading.value = false;
    controller = null;
    if (timer) {
        clearInterval(timer);
        timer = null;
    }
}

function apply(mode: 'replace' | 'append'): void
{
    if (!proposal.value) {
        return;
    }
    const nodes = proposal.value.root.children;
    if (mode === 'replace') {
        root.value.children.splice(0, root.value.children.length, ...nodes);
    } else {
        root.value.children.push(...nodes);
    }
    proposal.value = null;
}

onBeforeUnmount(cancel);
</script>
